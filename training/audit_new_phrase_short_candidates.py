"""Audit structurel uniquement; aucune validation linguistique automatique."""
import argparse,csv,json
from collections import defaultdict
from training.hybrid_inference_v7 import normalize_source

def main():
    p=argparse.ArgumentParser(description=__doc__)
    p.add_argument('--input',required=True)
    p.add_argument('--source-column',required=True)
    p.add_argument('--target-column',required=True)
    p.add_argument('--delimiter',choices=[',',';'],required=True)
    a=p.parse_args()
    groups=defaultdict(set);issues=[];count=0
    with open(a.input,encoding='utf-8-sig',newline='') as f:
        reader=csv.DictReader(f,delimiter=a.delimiter)
        if not {a.source_column,a.target_column}.issubset(reader.fieldnames or []): raise ValueError('Colonnes absentes')
        for i,row in enumerate(reader,2):
            count+=1
            s=normalize_source(row[a.source_column]);t=row[a.target_column].strip()
            if not s or not t or not 2<=len(s.split())<=4: issues.append(i)
            else: groups[s].add(t)
    print(json.dumps(dict(provenance='audit_structurel_reconstitue',rows=count,rows_to_review=issues,ambiguous_sources=[s for s,t in groups.items() if len(t)>1],linguistic_validation=False),ensure_ascii=False,indent=2))

if __name__=='__main__': main()
