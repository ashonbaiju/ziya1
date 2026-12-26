import re

with open('2.html', 'r', encoding='utf-8') as f:
    text = f.read()

m_start = text.find('id="productModal"')
if m_start == -1:
    m_start = text.find('class="product-modal"')

if m_start != -1:
    # Read backward a bit to catch the start of the div
    back_idx = max(0, m_start - 100)
    print("--- MODAL HTML ---")
    print(text[back_idx:back_idx+3500])

js_start = text.find('// Product Data')
if js_start == -1:
    js_start = text.rfind('<script>')

if js_start != -1:
    print("\n--- JS LOGIC ---")
    print(text[js_start:js_start+4000])

css_start = text.find('.product-modal {')
if css_start != -1:
    print("\n--- CSS LOGIC ---")
    print(text[css_start:css_start+2000])
