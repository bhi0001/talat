from __future__ import annotations
import argparse
import csv
import json
import sys
import warnings
from pathlib import Path, PosixPath
from torch.serialization import safe_globals
from typing import Any
from training.inference import build_inference_model, load_checkpoint, load_tokenizers, resolve_device, translate_text
PROJECT_ROOT = Path(__file__).resolve().parent.parent
LEXICON_PATH = PROJECT_ROOT / 'training' / 'output' / 'kelou_lexicon' / 'lexicon_high_confidence.csv'
DEFAULT_MODEL_ID = 26
DEFAULT_MODEL_DIR = PROJECT_ROOT / 'training' / 'output' / f'model_{DEFAULT_MODEL_ID}'

def normalize_source(text: str) -> str:
    return ' '.join(text.strip().lower().split())

def is_single_word(text: str) -> bool:
    normalized = normalize_source(text)
    if not normalized:
        return False
    return len(normalized.split()) == 1

def load_lexicon() -> dict[str, str]:
    if not LEXICON_PATH.is_file():
        raise FileNotFoundError(f'Lexique KÉLOU introuvable : {LEXICON_PATH}')
    lexicon: dict[str, str] = {}
    with LEXICON_PATH.open(encoding='utf-8', newline='') as file:
        reader = csv.DictReader(file)
        required_columns = {'source', 'fr'}
        if not reader.fieldnames:
            raise RuntimeError('Le fichier du lexique ne contient aucun en-tête.')
        missing_columns = required_columns - set(reader.fieldnames)
        if missing_columns:
            raise RuntimeError('Colonnes manquantes dans le lexique : ' + ', '.join(sorted(missing_columns)))
        for row in reader:
            source = normalize_source(row.get('source', ''))
            target = (row.get('fr', '') or '').strip()
            if source and target:
                lexicon[source] = target
    return lexicon

def translate_with_transformer(text: str, *, model_dir: Path, device_name: str, decoding: str, beam_size: int, length_penalty: float, no_repeat_ngram_size: int, max_length_override: int | None=None) -> dict[str, Any]:
    import time as _kelou_time
    _kelou_started = _kelou_time.perf_counter()
    checkpoint_path = model_dir / 'best_model.pt'
    if not checkpoint_path.is_file():
        raise FileNotFoundError(f'Checkpoint KÉLOU introuvable : {checkpoint_path}')
    device = resolve_device(device_name)
    with safe_globals([PosixPath]):
        checkpoint = load_checkpoint(model_dir, device)
    source_vocabulary, target_vocabulary = load_tokenizers(checkpoint)
    model = build_inference_model(checkpoint, source_vocabulary, target_vocabulary, device)
    configuration = checkpoint['configuration']
    if max_length_override is not None:
        max_length = int(max_length_override)
    else:
        max_length = int(configuration.get('max_translation_length', 80))
    with warnings.catch_warnings():
        warnings.simplefilter('ignore')
        translation, generated_indices = translate_text(model=model, text=text, source_vocabulary=source_vocabulary, target_vocabulary=target_vocabulary, device=device, max_length=max_length, decoding=decoding, beam_size=beam_size, length_penalty=length_penalty, no_repeat_ngram_size=no_repeat_ngram_size)
    _kelou_duration = _kelou_time.perf_counter() - _kelou_started
    _kelou_ids = source_vocabulary.encode(text.strip(), add_special_tokens=False)
    if getattr(source_vocabulary, 'tokenizer_type', 'word') == 'sentencepiece':
        _kelou_pieces = source_vocabulary.pieces(text.strip())
        if source_vocabulary.ids(text.strip()) != _kelou_ids:
            raise RuntimeError('Incoherence des identifiants SentencePiece')
    else:
        _kelou_pieces = [source_vocabulary.index_to_token[int(i)] for i in _kelou_ids]
    if len(_kelou_pieces) != len(_kelou_ids):
        raise RuntimeError('Incoherence entre pieces et identifiants')
    _kelou_unknown = sum((int(i) == source_vocabulary.unk_index for i in _kelou_ids))
    return {'translation': translation, 'device': str(device), 'max_translation_length': max_length, 'generated_token_count': len(generated_indices), 'model_path': str(checkpoint_path), 'checkpoint_epoch': checkpoint.get('epoch'), 'checkpoint_validation_loss': checkpoint.get('validation_loss'), 'source_vocab_size': len(source_vocabulary), 'target_vocab_size': len(target_vocabulary), 'inference_duration_seconds': _kelou_duration, 'source_pieces': _kelou_pieces, 'unknown_token_count': _kelou_unknown}

def build_success_result(*, source: str, translation: str, engine: str, model_id: int | None=None, model_path: str | None=None, decoding: str | None=None, beam_size: int | None=None, length_penalty: float | None=None, no_repeat_ngram_size: int | None=None, device: str | None=None, max_translation_length: int | None=None, generated_token_count: int | None=None) -> dict[str, Any]:
    result: dict[str, Any] = {'success': True, 'source': source, 'translation': translation, 'engine': engine, 'model_id': model_id if engine == 'transformer' else None}
    if engine == 'lexicon':
        result['lexicon_path'] = str(LEXICON_PATH)
        return result
    result.update({'decoding': decoding, 'beam_size': beam_size, 'length_penalty': length_penalty, 'no_repeat_ngram_size': no_repeat_ngram_size, 'device': device, 'max_translation_length': max_translation_length, 'generated_token_count': generated_token_count, 'model_path': model_path})
    return result

def build_error_result(error: Exception) -> dict[str, Any]:
    return {'success': False, 'error': str(error), 'error_type': error.__class__.__name__}

def output_result(result: dict[str, Any], *, json_only: bool, show_engine: bool) -> None:
    if json_only:
        print(json.dumps(result, ensure_ascii=False))
        return
    if not result.get('success'):
        print('Erreur KÉLOU :', result.get('error', 'Erreur inconnue'), file=sys.stderr)
        return
    if show_engine:
        print('[engine=' + str(result['engine']) + ']')
    print(result['translation'])

def main() -> int:
    parser = argparse.ArgumentParser(description='KÉLOU — moteur hybride lexique + Transformer')
    parser.add_argument('--text', required=True, type=str)
    parser.add_argument('--model-dir', type=str, default=str(DEFAULT_MODEL_DIR), help='Répertoire du modèle KÉLOU contenant best_model.pt.')
    parser.add_argument('--model-id', type=int, default=DEFAULT_MODEL_ID, help='Identifiant Laravel du modèle actif.')
    parser.add_argument('--device', choices=['auto', 'cpu', 'cuda'], default='auto')
    parser.add_argument('--decoding', choices=['greedy', 'beam'], default='beam')
    parser.add_argument('--beam-size', type=int, default=5)
    parser.add_argument('--length-penalty', type=float, default=0.8)
    parser.add_argument('--no-repeat-ngram-size', type=int, default=3)
    parser.add_argument('--max-length', type=int, default=None, help='Longueur maximale de génération. Si absente, utilise la valeur du checkpoint.')
    parser.add_argument('--show-engine', action='store_true', help='Affiche le moteur utilisé.')
    parser.add_argument('--json-only', action='store_true', help='Retourne uniquement une réponse JSON.')
    args = parser.parse_args()
    try:
        text = args.text.strip()
        if not text:
            raise ValueError('Le texte source est vide.')
        if args.model_id < 1:
            raise ValueError('model_id doit être supérieur ou égal à 1.')
        if args.beam_size < 1:
            raise ValueError('beam_size doit être supérieur ou égal à 1.')
        if args.length_penalty < 0:
            raise ValueError('length_penalty doit être positif ou nul.')
        if args.no_repeat_ngram_size < 0:
            raise ValueError('no_repeat_ngram_size doit être positif ou nul.')
        if args.max_length is not None and args.max_length < 1:
            raise ValueError('max_length doit être supérieur ou égal à 1.')
        model_dir = Path(args.model_dir).expanduser().resolve()
        lexicon = load_lexicon()
        normalized = normalize_source(text)
        if is_single_word(text) and normalized in lexicon:
            result = build_success_result(source=text, translation=lexicon[normalized], engine='lexicon')
            output_result(result, json_only=args.json_only, show_engine=args.show_engine)
            return 0
        transformer_result = translate_with_transformer(text, model_dir=model_dir, device_name=args.device, decoding=args.decoding, beam_size=args.beam_size, length_penalty=args.length_penalty, no_repeat_ngram_size=args.no_repeat_ngram_size, max_length_override=args.max_length)
        result = build_success_result(source=text, translation=transformer_result['translation'], engine='transformer', model_id=args.model_id, model_path=transformer_result['model_path'], decoding=args.decoding, beam_size=args.beam_size if args.decoding == 'beam' else None, length_penalty=args.length_penalty if args.decoding == 'beam' else None, no_repeat_ngram_size=args.no_repeat_ngram_size if args.decoding == 'beam' else None, device=transformer_result['device'], max_translation_length=transformer_result['max_translation_length'], generated_token_count=transformer_result['generated_token_count'])
        for _kelou_key in ('checkpoint_epoch', 'checkpoint_validation_loss', 'source_vocab_size', 'target_vocab_size', 'source_pieces', 'unknown_token_count', 'inference_duration_seconds'):
            if _kelou_key in transformer_result:
                result[_kelou_key] = transformer_result[_kelou_key]
        output_result(result, json_only=args.json_only, show_engine=args.show_engine)
        return 0
    except Exception as error:
        result = build_error_result(error)
        output_result(result, json_only=args.json_only, show_engine=False)
        return 1
if __name__ == '__main__':
    raise SystemExit(main())
