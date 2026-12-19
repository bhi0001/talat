"""Evaluation post-traitement exploratoire, sans chargement de checkpoint."""
import argparse, csv, json, hashlib
from pathlib import Path
from training.hybrid_inference_v7 import load_lexicon, route_prediction

def main(split='validation'):
    p=argparse.ArgumentParser(description=__doc__)
    p.add_argument('--evaluation-csv',type=Path,required=True)
    p.add_argument('--lexicon',type=Path,required=True)
    p.add_argument('--output-dir',type=Path,required=True)
    for name in ('source-column','reference-column','prediction-column','lexicon-source-column','lexicon-target-column'):
        p.add_argument('--'+name,required=True)
    p.add_argument('--delimiter',choices=[',',';'],required=True)
    p.add_argument('--lexicon-delimiter',choices=[',',';'],required=True)
    p.add_argument('--max-words',type=int,choices=range(1,5),required=True)
    p.add_argument('--expected-count',type=int,required=True)
    p.add_argument('--confirm-split',choices=[split],required=True)
    a=p.parse_args()
    lex=load_lexicon(a.lexicon,source_column=a.lexicon_source_column,target_column=a.lexicon_target_column,delimiter=a.lexicon_delimiter,max_words=a.max_words)
    with a.evaluation_csv.open(encoding='utf-8-sig',newline='') as f:
        reader=csv.DictReader(f,delimiter=a.delimiter)
        if not {a.source_column,a.reference_column,a.prediction_column}.issubset(reader.fieldnames or []):
            raise ValueError('Colonnes evaluation absentes')
        rows=list(reader)
    if len(rows)!=a.expected_count or not rows:
        raise ValueError('Effectif inattendu')
    results=[]
    for row in rows:
        source,ref,base=(row[k] for k in (a.source_column,a.reference_column,a.prediction_column))
        if not source.strip() or not ref.strip(): raise ValueError('Source ou reference vide')
        pred,route=route_prediction(source,base,lex)
        results.append(dict(source=source,reference=ref,baseline=base,hybrid=pred,route=route))
    from training.evaluate import compute_translation_metrics
    refs=[r['reference'] for r in results]
    summary=dict(provenance='reconstruction_exploratoire',split_declared=split,alignment_independently_verified=False,count=len(results),lexicon_routes=sum(r['route']=='lexicon' for r in results),baseline=compute_translation_metrics([r['baseline'] for r in results],refs),hybrid=compute_translation_metrics([r['hybrid'] for r in results],refs),inputs={str(path):hashlib.sha256(path.read_bytes()).hexdigest() for path in (a.evaluation_csv,a.lexicon)})
    a.output_dir.mkdir(parents=False,exist_ok=False)
    with (a.output_dir/'predictions.csv').open('x',encoding='utf-8',newline='') as f:
        writer=csv.DictWriter(f,fieldnames=list(results[0]));writer.writeheader();writer.writerows(results)
    with (a.output_dir/'summary.json').open('x',encoding='utf-8') as f: json.dump(summary,f,ensure_ascii=False,indent=2)

if __name__=='__main__': main()
