"""Reconstruction exploratoire, non equivalente au V7 historique."""
import csv
import unicodedata

def normalize_source(text):
    return ' '.join(unicodedata.normalize('NFC', text).lower().replace('’', "'").split())

def load_lexicon(path, *, source_column, target_column, delimiter, max_words):
    result = {}
    with open(path, encoding='utf-8-sig', newline='') as handle:
        reader = csv.DictReader(handle, delimiter=delimiter)
        if not {source_column, target_column}.issubset(reader.fieldnames or []):
            raise ValueError('Colonnes lexicales absentes')
        for row in reader:
            source = normalize_source(row[source_column])
            target = row[target_column].strip()
            if not source or not target:
                raise ValueError('Entree lexicale vide')
            if len(source.split()) > max_words:
                continue
            if source in result and result[source] != target:
                raise ValueError('Conflit lexical: ' + source)
            result[source] = target
    if not result:
        raise ValueError('Lexique vide')
    return result

def route_prediction(source, neural_prediction, lexicon):
    key = normalize_source(source)
    if key in lexicon:
        return lexicon[key], 'lexicon'
    return neural_prediction, 'transformer'
