import re

def analyze():
    try:
        with open('2.html', 'r', encoding='utf-8') as f:
            text_2 = f.read()
    except:
        print("Could not read 2.html")
        return
        
    try:
        with open('slider_test.html', 'r', encoding='utf-8') as f:
            text_s = f.read()
    except:
        print("Could not read slider_test.html")
        return

    # Find classes using naive regex
    classes_2 = set(re.findall(r'class=[\'\"]([^\'\"]+)[\'\"]', text_2))
    classes_s = set(re.findall(r'class=[\'\"]([^\'\"]+)[\'\"]', text_s))
    
    # Flatten multi-class strings
    all_c_2 = set()
    for c in classes_2:
        all_c_2.update(c.split())
        
    all_c_s = set()
    for c in classes_s:
        all_c_s.update(c.split())

    diff = all_c_2 - all_c_s
    
    print("Core functional classes found in 2.html but NOT in slider_test.html:")
    keywords = ['modal', 'popup', 'whatsapp', 'cart', 'form', 'measure', 'filter', 'quick', 'sidebar']
    missing_features = set()
    for c in diff:
        for k in keywords:
            if k in c.lower():
                missing_features.add(c)
                
    for f in sorted(list(missing_features)):
        print(" - " + f)

    ids_2 = set(re.findall(r'id=[\'\"]([^\'\"]+)[\'\"]', text_2))
    ids_s = set(re.findall(r'id=[\'\"]([^\'\"]+)[\'\"]', text_s))
    missing_ids = ids_2 - ids_s
    
    print("\nNotable missing IDs:")
    for i in sorted(list(missing_ids)):
        if any(k in i.lower() for k in keywords):
            print(" - " + i)

if __name__ == '__main__':
    analyze()
