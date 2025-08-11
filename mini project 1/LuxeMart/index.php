<?php 
session_start();
require_once 'config.php';

// Fetch locations from database
$locations = [];
$loc_sql = "SELECT id, city, state FROM locations ORDER BY state, city";
if($loc_result = $mysqli->query($loc_sql)) {
    while($row = $loc_result->fetch_assoc()) {
        $locations[] = $row;
    }
}

// Products query remains same
$products = [];
$sql = "SELECT id, name, price, original_price, rating, reviews, prime, deal, department_slug as department, subsection, image FROM products ORDER BY id";
if($result = $mysqli->query($sql)) {
    while($row = $result->fetch_assoc()) {
        $row['id'] = (int)$row['id'];
        $row['price'] = (float)$row['price'];
        $row['originalPrice'] = $row['original_price'] ? (float)$row['original_price'] : null;
        unset($row['original_price']);
        $row['rating'] = (float)$row['rating'];
        $row['reviews'] = (int)$row['reviews'];
        $row['prime'] = (bool)$row['prime'];
        $row['deal'] = (bool)$row['deal'];
        $products[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LuxeMart - Online Shopping</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        /* Previous styles remain same */
        
        /* New styles for location selector */
        .location-selector {
            position: relative;
            display: inline-block;
        }
        .location-dropdown {
            display: none;
            position: absolute;
            background: white;
            min-width: 300px;
            box-shadow: 0 8px 16px rgba(0,0,0,0.1);
            z-index: 100;
            border-radius: 8px;
            padding: 15px;
            max-height: 400px;
            overflow-y: auto;
        }
        .location-dropdown.show {
            display: block;
        }
        .location-item {
            padding: 8px 12px;
            cursor: pointer;
        }
        .location-item:hover {
            background: #f5f5f5;
        }
        .location-group {
            margin-bottom: 10px;
        }
        .location-group-title {
            font-weight: bold;
            padding: 5px 10px;
            background: #f0f0f0;
            border-radius: 4px;
            margin-bottom: 5px;
        }
    </style>
</head>
<body class="bg-gray-100">
    <!-- Top Header - Updated with enhanced functionality -->
    <div class="bg-gray-800 text-white text-sm py-2">
        <div class="max-w-7xl mx-auto px-4 flex justify-between items-center">
            <!-- Location Selector - Now interactive -->
            <div class="location-selector flex items-center space-x-1 cursor-pointer" 
                 onclick="toggleLocationDropdown()">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                </svg>
                <span id="current-location">Deliver to New York 10001</span>
                <div id="location-dropdown" class="location-dropdown">
                    <input type="text" id="location-search" placeholder="Search for city or zip..." 
                           class="w-full px-3 py-2 border mb-3 rounded" oninput="filterLocations()">
                    <div id="location-options">
                        <?php 
                        $current_state = '';
                        foreach($locations as $loc):
                            if($loc['state'] != $current_state):
                                $current_state = $loc['state'];
                                echo '<div class="location-group">
                                    <div class="location-group-title">'.$current_state.'</div>';
                            endif;
                            echo '<div class="location-item" data-city="'.$loc['city'].'" data-state="'.$loc['state'].'" 
                                  onclick="selectLocation(\''.$loc['city'].', '.$loc['state'].'\')">
                                  '.$loc['city'].', '.$loc['state'].'</div>';
                            if(next($locations) && $loc['state'] != $locations[array_keys($locations)[array_search($loc, $locations)+1]]['state']):
                                echo '</div>';
                            endif;
                        endforeach;
                        ?>
                    </div>
                </div>
            </div>

            <div class="flex items-center space-x-4">
                <div id="user-section">
                    <?php if (isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true): ?>
                        <div id="logged-in">
                            <span>Hello, <span id="username-display"><?php echo htmlspecialchars($_SESSION['name']); ?></span></span>
                            <a href="auth/logout.php" class="ml-2 hover:underline text-xs">Sign Out</a>
                        </div>
                    <?php else: ?>
                        <div id="logged-out" class="flex items-center space-x-2">
                            <button onclick="showLoginModal()" class="hover:underline">Hello, Sign in</button>
                            <span>|</span>
                            <button onclick="showSignupModal()" class="hover:underline">Start here</button>
                        </div>
                    <?php endif; ?>
                </div>
                <span onclick="showLanguageModal()" class="cursor-pointer">🇺🇸 EN</span>
            </div>
        </div>
    </div>

    <!-- Main Header with Enhanced Search -->
    <header class="Luxe-blue text-blue-800">
        <div class="max-w-7xl mx-auto px-4 py-3">
            <div class="flex items-center justify-between">
                <!-- Logo -->
                <div class="flex items-center space-x-4">
                    <h1 class="text-2xl font-bold cursor-pointer" onclick="scrollToSection('hero')">
                        Luxe<span class="text-orange-400">Mart</span>
                    </h1>
                </div>

                <!-- Enhanced Search Bar with Department Filtering -->
                <div class="flex-1 max-w-2xl mx-8">
                    <form onsubmit="handleSearch(event)" class="flex">
                        <select id="search-department" class="bg-gray-200 text-gray-800 px-3 py-2 rounded-l border-r border-gray-300 text-sm">
                            <option value="all">All Departments</option>
                            <option value="electronics">Electronics</option>
                            <option value="fashion">Fashion</option>
                            <option value="home">Home & Garden</option>
                            <option value="books">Books</option>
                            <option value="toys">Toys & Games</option>
                            <option value="beauty">Beauty</option>
                            <option value="tools">Tools</option>
                        </select>
                        <input type="text" id="search-input" placeholder="Search LuxeMart" class="flex-1 px-4 py-2 text-gray-800">
                        <button type="submit" class="amazon-orange px-4 py-2 rounded-r hover:bg-orange-600">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                            </svg>
                        </button>
                    </form>
                </div>

                <!-- Right Side - No changes -->
                <div class="flex items-center space-x-6">
                    <!-- Same as before -->
                </div>
            </div>
        </div>

        <!-- Category Navigation - Now tracks active state properly -->
        <div class="amazon-light-blue">
            <div class="max-w-7xl mx-auto px-4">
                <div class="flex items-center space-x-6 py-2 text-sm">
                    <button id="all-products-btn" onclick="showAllProducts()" class="category-nav px-3 py-1 rounded hover:bg-gray-600">🏠 All</button>
                    <button id="electronics-btn" onclick="filterByDepartment('electronics')" class="category-nav px-3 py-1 rounded hover:bg-gray-600">📱 Electronics</button>
                    <button id="fashion-btn" onclick="filterByDepartment('fashion')" class="category-nav px-3 py-1 rounded hover:bg-gray-600">👕 Fashion</button>
                    <button id="home-btn" onclick="filterByDepartment('home')" class="category-nav px-3 py-1 rounded hover:bg-gray-600">🏠 Home & Garden</button>
                    <button id="books-btn" onclick="filterByDepartment('books')" class="category-nav px-3 py-1 rounded hover:bg-gray-600">📚 Books</button>
                    <button id="toys-btn" onclick="filterByDepartment('toys')" class="category-nav px-3 py-1 rounded hover:bg-gray-600">🎮 Toys & Games</button>
                    <button id="beauty-btn" onclick="filterByDepartment('beauty')" class="category-nav px-3 py-1 rounded hover:bg-gray-600">💄 Beauty</button>
                    <button id="tools-btn" onclick="filterByDepartment('tools')" class="category-nav px-3 py-1 rounded hover:bg-gray-600">🔧 Tools</button>
                    <button id="deals-btn" onclick="showDeals()" class="category-nav px-3 py-1 rounded hover:bg-gray-600 text-orange-400">⚡ Today's Deals</button>
                </div>
            </div>
        </div>
    </header>

    <!-- Rest of the HTML remains the same -->
    <!-- ... -->

    <script>
        // Products data (from PHP)
        const products = <?php echo json_encode($products, JSON_PRETTY_PRINT); ?>;
        let currentProducts = products;
        
        // New location functionality
        function toggleLocationDropdown() {
            document.getElementById('location-dropdown').classList.toggle('show');
        }
        
        function filterLocations() {
            const searchTerm = document.getElementById('location-search').value.toLowerCase();
            const locations = document.querySelectorAll('.location-item');
            
            locations.forEach(loc => {
                const text = loc.textContent.toLowerCase();
                loc.style.display = text.includes(searchTerm) ? 'block' : 'none';
                
                // Show/hide state headers based on visible cities
                const stateHeader = loc.closest('.location-group').querySelector('.location-group-title');
                const hasVisibleItems = Array.from(loc.closest('.location-group').querySelectorAll('.location-item'))
                    .some(item => item.style.display !== 'none');
                
                stateHeader.style.display = hasVisibleItems ? 'block' : 'none';
            });
        }
        
        function selectLocation(location) {
            document.getElementById('current-location').textContent = `Deliver to ${location}`;
            toggleLocationDropdown();
            showCustomAlert(`Delivery location changed to ${location}`);
        }
        
        // Enhanced search functionality
        function handleSearch(event) {
            event.preventDefault();
            const searchTerm = document.getElementById('search-input').value.trim();
            const department = document.getElementById('search-department').value;
            
            if (!searchTerm) {
                // If no search term, just filter by department
                if (department === 'all') {
                    showAllProducts();
                } else {
                    filterByDepartment(department);
                }
                return;
            }
            
            let results = products.filter(product => 
                product.name.toLowerCase().includes(searchTerm.toLowerCase())
            );
            
            if (department !== 'all') {
                results = results.filter(product => product.department === department);
            }
            
            currentProducts = results;
            document.getElementById('department-title').textContent = 
                `Search Results for "${searchTerm}"${department !== 'all' ? ` in ${department}` : ''}`;
            
            if (department !== 'all') {
                document.getElementById('breadcrumb').innerHTML = `Search: "${searchTerm}" in ${department}`;
            } else {
                document.getElementById('breadcrumb').innerHTML = `Search: "${searchTerm}"`;
            }
            
            displayProducts(results);
            updateResultsCount(results.length);
            scrollToSection('products');
            
            // Highlight search in navigation
            const searchBtn = document.getElementById('search-department');
            if (department === 'all') {
                setActiveCategoryButton('all-products-btn');
            } else {
                setActiveCategoryButton(`${department}-btn`);
            }
        }
        
        // Initialize with first location
        document.addEventListener('DOMContentLoaded', function() {
            displayProducts(products);
            updateResultsCount(products.length);
            setActiveCategoryButton('all-products-btn');
            
            <?php if(!empty($locations)): ?>
                document.getElementById('current-location').textContent = 
                    `Deliver to <?php echo $locations[0]['city'].', '.$locations[0]['state'] ?>`;
            <?php endif; ?>
        });

        // Previous JavaScript functions remain the same
        // ... (displayProducts, filterByDepartment, etc.) ...
    </script>
</body>
</html>
