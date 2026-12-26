import re
import os

# Target file in the current directory
target_file = 'index.php'

if not os.path.exists(target_file):
    print(f"Error: {target_file} not found in the current directory.")
    exit()

with open(target_file, 'r', encoding='utf-8') as f:
    content = f.read()

# Look for body start (after opening <body> tag)
body_match = re.search(r'<body[^>]*>', content)
if not body_match:
    print("Error: Could not find <body> tag.")
    exit()

body_start = body_match.end()

# Look for script start (closing point for body content)
script_start = content.find('<script>')
if script_start == -1:
    # If no <script> tag, look for </body>
    script_start = content.find('</body>')

if body_start > -1 and script_start > -1:
    body_content = content[body_start:script_start].strip()
    
    # In ziya_22, we use the whole body content for both desktop and mobile
    desktop_content = body_content
    
    new_html = f'''
    <div class="desktop-ui">
{desktop_content}
    </div>
    
    <div class="mobile-ui">
        <!-- New Mobile Minimal Header -->
        <div class="mobile-header">
            <div class="logo">
                <img src="logo_new1.png" alt="Ziya Designs Stories">
            </div>
            <div class="mobile-header-actions">
                <i class="far fa-bell"></i>
            </div>
        </div>

        <!-- Mobile App Bottom Nav -->
        <div class="mobile-app-bar">
            <a href="#" class="app-bar-item active"><i class="fas fa-home"></i><span>Home</span></a>
            <a href="#" class="app-bar-item"><i class="fas fa-search"></i><span>Search</span></a>
            <a href="#" class="app-bar-item"><i class="far fa-heart"></i><span>Wishlist</span></a>
            <a href="#" class="app-bar-item"><i class="far fa-user"></i><span>Profile</span></a>
        </div>
        
{desktop_content}
    </div>
'''
    
    final_content = content[:body_start] + '\n' + new_html + '\n    ' + content[script_start:]
    
    css_addition = '''
        /* Dual UI Setup */
        @media (min-width: 769px) {
            .mobile-ui { display: none !important; }
            .desktop-ui { display: block !important; }
        }
        @media (max-width: 768px) {
            html, body {
                overscroll-behavior-y: none; /* Prevent app bounce */
            }
            .desktop-ui { display: none !important; }
            .mobile-ui { display: block !important; padding-bottom: 70px; }
            
            /* Hide the imported desktop header from mobile-ui */
            .mobile-ui .main-header { display: none !important; }
            
            /* Ensure Zylish background works with app */
            body { background-color: var(--bg-light); }
            
            /* Mobile Header Styles */
            .mobile-header {
                display:flex; 
                justify-content:space-between; 
                align-items:center; 
                padding: 15px 20px; 
                background: #fff; 
                position: sticky; 
                top: 0; 
                z-index: 1000; 
                box-shadow: 0 2px 10px rgba(0,0,0,0.02);
            }
            .mobile-header .logo img {
                height: 45px; 
                width: auto; 
                object-fit: contain;
            }
            .mobile-header-actions {
                display:flex; 
                gap: 20px; 
                align-items: center; 
                color: #222; 
                font-size: 1.1rem;
            }

            /* Mobile App Bottom Bar CSS */
            .mobile-app-bar {
                position: fixed;
                bottom: 0;
                left: 0;
                width: 100%;
                background-color: #fff;
                box-shadow: 0 -2px 10px rgba(0,0,0,0.08);
                display: flex;
                justify-content: space-around;
                align-items: center;
                height: 65px;
                z-index: 3000;
                border-top: 1px solid #f9f9f9;
                padding-bottom: env(safe-area-inset-bottom); /* iPhone support */
            }
            .app-bar-item {
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                color: #888;
                text-decoration: none;
                gap: 5px;
                flex: 1;
                transition: color 0.3s;
                height: 100%;
            }
            .app-bar-item i { font-size: 1.2rem; margin-top: 5px; }
            .app-bar-item span { font-size: 0.65rem; font-weight: 500; font-family: var(--font-body); }
            .app-bar-item.active { color: var(--accent-color); }
        }
    '''
    
    # Try to find </style> to insert CSS
    if '</style>' in final_content:
        final_content = final_content.replace('</style>', css_addition + '\n    </style>')
    else:
        # If no style tag, add one before </head>
        final_content = final_content.replace('</head>', f'<style>{css_addition}</style>\n</head>')
    
    with open(target_file, 'w', encoding='utf-8') as f:
        f.write(final_content)
    
    print(f'Successfully split {target_file} into Dual UI')
else:
    print('Failed to find body or script tags')
