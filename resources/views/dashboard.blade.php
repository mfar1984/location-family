<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>LocaFam - Family Location Tracker</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    
    <!-- Material Symbols Outlined -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" />
    
    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
          integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY="
          crossorigin=""/>
    
    <!-- Admin Settings CSS -->
    <link rel="stylesheet" href="{{ asset('css/admin-settings.css') }}?v={{ filemtime(public_path('css/admin-settings.css')) }}">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body, html {
            height: 100%;
            width: 100%;
            overflow: hidden;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
        }
        
        #map {
            height: 100vh;
            width: 100vw;
        }
        
        /* Info Drawer Styles */
        #info-drawer {
            position: fixed;
            top: 0;
            right: -400px;
            width: 400px;
            height: 100vh;
            background: white;
            box-shadow: -2px 0 10px rgba(0, 0, 0, 0.2);
            transition: right 0.3s ease-in-out;
            z-index: 1000;
            overflow-y: auto;
        }
        
        #info-drawer.open {
            right: 0;
        }
        
        #drawer-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            background: rgba(0, 0, 0, 0.5);
            z-index: 999;
            display: none;
        }
        
        #drawer-overlay.visible {
            display: block;
        }
        
        .drawer-header {
            padding: 18px 20px;
            background: white;
            border-bottom: 1px solid #e1e5e9;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
        }
        
        .drawer-header-content {
            display: flex;
            align-items: center;
            gap: 12px;
            flex: 1;
        }
        
        .drawer-avatar {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            border: 2px solid #4299e1;
            overflow: hidden;
            background: #4299e1;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            flex-shrink: 0;
            color: white;
        }
        
        .drawer-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .drawer-header h2 {
            margin: 0;
            font-size: 16px;
            font-weight: 600;
            color: #2d3748;
        }
        
        .close-btn {
            background: none;
            border: none;
            color: #a0aec0;
            font-size: 24px;
            cursor: pointer;
            padding: 4px;
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 4px;
            transition: color 0.2s, transform 0.3s ease;
            transform: rotate(0deg);
        }
        
        .close-btn:hover {
            color: #ef4444;
            transform: rotate(90deg);
        }
        
        .drawer-content {
            padding: 0;
        }
        
        /* Tab Navigation Styles */
        .drawer-tabs {
            display: flex;
            background: #f8f9fa;
            border-bottom: 1px solid #e9ecef;
        }
        
        .drawer-tab-btn {
            flex: 1;
            padding: 14px 12px;
            background: none;
            border: none;
            cursor: pointer;
            font-size: 11px;
            font-weight: 500;
            color: #6c757d;
            border-bottom: 2px solid transparent;
            transition: all 0.2s ease;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 4px;
        }
        
        .drawer-tab-btn.active {
            color: #495057;
            background: white;
            border-bottom-color: #4299e1;
        }
        
        .drawer-tab-btn:hover:not(.active) {
            background: #f1f3f4;
            color: #495057;
        }
        
        .drawer-tab-icon {
            font-size: 16px;
        }
        
        .drawer-tab-content {
            padding: 16px;
            display: none;
            max-height: calc(100vh - 200px);
            overflow-y: auto;
        }
        
        .drawer-tab-content.active {
            display: block;
        }
        
        .info-section {
            margin-bottom: 20px;
        }
        
        .info-section h3 {
            font-size: 11px;
            font-weight: 600;
            color: #a0aec0;
            text-transform: uppercase;
            margin-bottom: 10px;
            letter-spacing: 0.5px;
        }
        
        .info-item {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #f1f3f4;
            gap: 12px;
        }
        
        .info-item:last-child {
            border-bottom: none;
        }
        
        .info-label {
            font-weight: 500;
            color: #495057;
            font-size: 12px;
            flex-shrink: 0;
        }
        
        .info-value {
            color: #718096;
            text-align: right;
            font-size: 12px;
            word-break: break-word;
        }
        
        .status-badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
        }
        
        .status-active {
            background: #d4edda;
            color: #155724;
        }
        
        .status-stale {
            background: #fff3cd;
            color: #856404;
        }
        
        .status-inactive {
            background: #f8d7da;
            color: #721c24;
        }
        
        .battery-indicator {
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        
        .battery-bar {
            width: 50px;
            height: 10px;
            border: 2px solid #495057;
            border-radius: 3px;
            position: relative;
            overflow: hidden;
        }
        
        .battery-fill {
            height: 100%;
            transition: width 0.3s, background-color 0.3s;
        }
        
        .battery-fill.high {
            background: #27ae60;
        }
        
        .battery-fill.medium {
            background: #f39c12;
        }
        
        .battery-fill.low {
            background: #e74c3c;
        }
        
        /* Manual Update Button Styles */
        .update-button {
            width: 100%;
            padding: 10px 16px;
            background: #4299e1;
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
            transition: background 0.2s, opacity 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }
        
        .update-button:hover:not(:disabled) {
            background: #3182ce;
        }
        
        .update-button:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }
        
        .update-button .spinner {
            width: 14px;
            height: 14px;
            border: 2px solid rgba(255, 255, 255, 0.3);
            border-top-color: white;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        .update-message {
            margin-top: 10px;
            padding: 8px 12px;
            border-radius: 6px;
            font-size: 12px;
            text-align: center;
            display: none;
        }
        
        .update-message.success {
            background: #d4edda;
            color: #155724;
            display: block;
        }
        
        .update-message.error {
            background: #f8d7da;
            color: #721c24;
            display: block;
        }
    </style>
    <link rel="stylesheet" href="{{ asset('css/device-panel.css') }}?v={{ filemtime(public_path('css/device-panel.css')) }}">
</head>
<body>
    <!-- Floating User Menu -->
    <div id="floating-user-menu" style="position: fixed; top: 20px; right: 20px; z-index: 1001;">
        <!-- User Avatar Button -->
        <div id="user-avatar-btn" style="
            width: 44px;
            height: 44px;
            border-radius: 50%;
            background: #2196F3;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: 0 2px 8px rgba(0,0,0,0.15);
            transition: transform 0.2s, box-shadow 0.2s;
            color: white;
            font-size: 24px;
            font-weight: 400;
        " onmouseover="this.style.transform='scale(1.05)'; this.style.boxShadow='0 4px 12px rgba(0,0,0,0.2)'" 
           onmouseout="this.style.transform='scale(1)'; this.style.boxShadow='0 2px 8px rgba(0,0,0,0.15)'">
            👤
        </div>
        
        <!-- Dropdown Menu -->
        <div id="user-dropdown" style="
            position: absolute;
            top: 60px;
            right: 0;
            background: white;
            border-radius: 12px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
            min-width: 200px;
            opacity: 0;
            visibility: hidden;
            transform: translateY(-10px);
            transition: all 0.3s ease;
            overflow: hidden;
        ">
            <!-- User Info Header -->
            <div style="padding: 14px 16px; background: #f8f9fa; border-bottom: 1px solid #e9ecef;">
                <div style="font-weight: 500; color: #2c3e50; font-size: 14px;">{{ Auth::user()->username }}</div>
                <div style="font-size: 12px; color: #6c757d;">{{ Auth::user()->email }}</div>
            </div>
            
            <!-- Menu Items -->
            <div style="padding: 8px 0;">
                <div id="profile-settings-btn" style="
                    padding: 12px 16px;
                    cursor: pointer;
                    transition: background 0.2s;
                    display: flex;
                    align-items: center;
                    gap: 10px;
                    font-size: 14px;
                    color: #495057;
                " onmouseover="this.style.background='#f8f9fa'" onmouseout="this.style.background='transparent'">
                    <span>⚙️</span>
                    <span>Profile Settings</span>
                </div>
                
                @if(Auth::user()->isAdmin())
                <div id="admin-settings-btn" style="
                    padding: 12px 16px;
                    cursor: pointer;
                    transition: background 0.2s;
                    display: flex;
                    align-items: center;
                    gap: 10px;
                    font-size: 14px;
                    color: #495057;
                " onmouseover="this.style.background='#f8f9fa'" onmouseout="this.style.background='transparent'" onclick="openAdminModal()">
                    <span>🔧</span>
                    <span>Admin Settings</span>
                </div>
                @endif
                
                <div style="height: 1px; background: #e9ecef; margin: 4px 0;"></div>
                
                <form method="POST" action="{{ route('logout') }}" style="margin: 0;">
                    @csrf
                    <button type="submit" style="
                        width: 100%;
                        padding: 12px 16px;
                        background: none;
                        border: none;
                        cursor: pointer;
                        transition: background 0.2s;
                        display: flex;
                        align-items: center;
                        gap: 10px;
                        font-size: 14px;
                        color: #dc3545;
                        text-align: left;
                    " onmouseover="this.style.background='#f8f9fa'" onmouseout="this.style.background='transparent'">
                        <span>🚪</span>
                        <span>Logout</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
    
    <aside id="device-panel" aria-label="Devices">
        <div class="device-panel-head">
            <h1>{{ Auth::user()->isAdmin() ? 'All devices' : 'My family' }}</h1>
            <input type="search" id="device-search" class="device-search" aria-label="Search devices"
                   placeholder="{{ Auth::user()->isAdmin() ? 'Search name or owner' : 'Search name' }}">
            <div class="device-filters">
                <button type="button" class="device-filter" data-status="all" aria-pressed="true">All <span class="count"></span></button>
                <button type="button" class="device-filter" data-status="online" aria-pressed="false">Online <span class="count"></span></button>
                <button type="button" class="device-filter" data-status="late" aria-pressed="false">Late <span class="count"></span></button>
                <button type="button" class="device-filter" data-status="offline" aria-pressed="false">Offline <span class="count"></span></button>
            </div>
        </div>
        <ul id="device-list" class="device-list"><li class="device-empty">Loading devices...</li></ul>
        <div id="device-panel-foot" class="device-panel-foot" role="status"></div>
    </aside>
    
    <div id="map"></div>
    
    <!-- Drawer Overlay -->
    <div id="drawer-overlay"></div>
    
    <!-- Info Drawer -->
    <div id="info-drawer">
        <div class="drawer-header">
            <div class="drawer-header-content">
                <div class="drawer-avatar" id="drawer-avatar">
                    <!-- Avatar will be inserted here -->
                </div>
                <h2 id="drawer-device-name">Device Info</h2>
            </div>
            <button class="close-btn" id="close-drawer">&times;</button>
        </div>
        <div class="drawer-content">
            <!-- Tab Navigation - Same as Profile Settings -->
            <div style="
                display: flex;
                background: #f8f9fa;
                border-bottom: 1px solid #e9ecef;
            ">
                <button class="drawer-tab-btn active" data-tab="location" style="
                    flex: 1;
                    padding: 14px;
                    background: none;
                    border: none;
                    cursor: pointer;
                    font-size: 11px;
                    font-weight: 500;
                    color: #6c757d;
                    border-bottom: 2px solid transparent;
                    transition: all 0.2s;
                    display: flex;
                    flex-direction: column;
                    align-items: center;
                    gap: 4px;
                ">
                    <span class="material-symbols-outlined" style="font-size: 18px; font-weight: 300;">location_on</span>
                    <span>Location</span>
                </button>
                <button class="drawer-tab-btn" data-tab="device" style="
                    flex: 1;
                    padding: 14px;
                    background: none;
                    border: none;
                    cursor: pointer;
                    font-size: 11px;
                    font-weight: 500;
                    color: #6c757d;
                    border-bottom: 2px solid transparent;
                    transition: all 0.2s;
                    display: flex;
                    flex-direction: column;
                    align-items: center;
                    gap: 4px;
                ">
                    <span class="material-symbols-outlined" style="font-size: 18px; font-weight: 300;">smartphone</span>
                    <span>Device</span>
                </button>
                <button class="drawer-tab-btn" data-tab="history" style="
                    flex: 1;
                    padding: 14px;
                    background: none;
                    border: none;
                    cursor: pointer;
                    font-size: 11px;
                    font-weight: 500;
                    color: #6c757d;
                    border-bottom: 2px solid transparent;
                    transition: all 0.2s;
                    display: flex;
                    flex-direction: column;
                    align-items: center;
                    gap: 4px;
                ">
                    <span class="material-symbols-outlined" style="font-size: 18px; font-weight: 300;">route</span>
                    <span>History</span>
                </button>
            </div>
            
            <!-- Tab 1: Location & Status -->
            <div class="drawer-tab-content active" id="location-tab">
                <div class="info-section">
                    <h3>Location</h3>
                    <div class="info-item">
                        <span class="info-label">Latitude</span>
                        <span class="info-value" id="drawer-latitude">-</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Longitude</span>
                        <span class="info-value" id="drawer-longitude">-</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Accuracy</span>
                        <span class="info-value" id="drawer-accuracy">-</span>
                    </div>
                </div>
                
                <div class="info-section">
                    <h3>Device Status</h3>
                    <div class="info-item">
                        <span class="info-label">Battery Level</span>
                        <span class="info-value">
                            <div class="battery-indicator">
                                <span id="drawer-battery-text">-</span>
                                <div class="battery-bar">
                                    <div class="battery-fill" id="drawer-battery-bar"></div>
                                </div>
                            </div>
                        </span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Signal Strength</span>
                        <span class="info-value" id="drawer-signal">-</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Status</span>
                        <span class="info-value" id="drawer-status">-</span>
                    </div>
                </div>
                
                <div class="info-section">
                    <h3>Last Update</h3>
                    <div class="info-item">
                        <span class="info-label">Timestamp</span>
                        <span class="info-value" id="drawer-timestamp">-</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Time Ago</span>
                        <span class="info-value" id="drawer-time-ago">-</span>
                    </div>
                </div>
                
                <div class="info-section">
                    <h3>Actions</h3>
                    <button class="update-button" id="manual-update-btn">
                        <span id="update-btn-text">Request Update</span>
                    </button>
                    <div class="update-message" id="update-message"></div>
                </div>

                <div class="info-section device-commands" id="device-commands">
                    <h3>Phone controls</h3>
                    <p class="command-state" id="command-state" role="status">-</p>
                    <label class="command-label" for="command-message">Message shown on the phone (optional)</label>
                    <input type="text" id="command-message" maxlength="200" placeholder="e.g. Please call mum">
                    <div class="command-buttons">
                        <button type="button" class="update-button" id="alarm-btn">Play sound</button>
                        <button type="button" class="update-button secondary" id="stop-alarm-btn">Stop sound</button>
                    </div>
                    <button type="button" class="update-button danger" id="lock-btn">Lock phone</button>
                    <div class="update-message" id="command-result"></div>
                </div>
            </div>
            
            <!-- Tab 2: Device Info -->
            <div class="drawer-tab-content" id="device-tab">
                <div class="info-section" id="device-info-section">
                    <h3>Device Information</h3>
                    <div class="info-item">
                        <span class="info-label">IP Address</span>
                        <span class="info-value" id="drawer-ip-address">-</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Device Model</span>
                        <span class="info-value" id="drawer-device-model">-</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Device Brand</span>
                        <span class="info-value" id="drawer-device-brand">-</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">OS Version</span>
                        <span class="info-value" id="drawer-os-version">-</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">App Version</span>
                        <span class="info-value" id="drawer-app-version">-</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Device ID</span>
                        <span class="info-value" id="drawer-device-id">-</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Serial Number</span>
                        <span class="info-value" id="drawer-serial-number">-</span>
                    </div>
                    <div class="info-item" id="phone-number-item" style="display: none;">
                        <span class="info-label">Phone Number</span>
                        <span class="info-value" id="drawer-phone-number">-</span>
                    </div>
                </div>
            </div>
            
            <!-- Tab 3: Movement history -->
            <div class="drawer-tab-content" id="history-tab">
                <div class="info-section">
                    <h3>Movement history</h3>
                    <div class="history-controls">
                        <button type="button" id="history-prev" aria-label="Previous day">&lsaquo;</button>
                        <input type="date" id="history-date" aria-label="Day">
                        <button type="button" id="history-next" aria-label="Next day">&rsaquo;</button>
                    </div>
                    <div class="history-summary" id="history-summary" role="status"></div>
                </div>
                <ul class="history-list" id="history-list"></ul>
            </div>
        </div>
    </div>
    
    <!-- Leaflet JS -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
            integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo="
            crossorigin=""></script>
    
    <script src="{{ asset('js/device-panel.js') }}?v={{ filemtime(public_path('js/device-panel.js')) }}"></script>
    <script src="{{ asset('js/device-history.js') }}?v={{ filemtime(public_path('js/device-history.js')) }}"></script>
    <script src="{{ asset('js/device-commands.js') }}?v={{ filemtime(public_path('js/device-commands.js')) }}"></script>
    
    <script>
        // Initialize map with default coordinates (will be updated from settings)
        let mapCenter = [21.4225, 39.8262]; // Default Mecca coordinates
        
        // Load map configuration from public settings
        async function loadMapConfiguration() {
            try {
                const response = await fetch('/api/public/settings');
                const data = await response.json();
                
                if (data.success) {
                    const lat = parseFloat(data.data.map_center_lat) || 21.4225;
                    const lng = parseFloat(data.data.map_center_lng) || 39.8262;
                    mapCenter = [lat, lng];
                    
                    // Update map center if map is already initialized
                    if (window.map) {
                        map.setView(mapCenter, 13);
                    }
                }
            } catch (error) {
                // Using default map center (Mecca)
            }
        }
        
        // Add custom location button to map
        function addLocationButton(map) {
            // Create custom control
            const LocationControl = L.Control.extend({
                onAdd: function(map) {
                    const container = L.DomUtil.create('div', 'leaflet-bar leaflet-control leaflet-control-custom');
                    
                    container.style.backgroundColor = 'white';
                    container.style.backgroundImage = 'url(data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjQiIGhlaWdodD0iMjQiIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj4KPHBhdGggZD0iTTEyIDhDMTMuMSA4IDE0IDguOSAxNCA5QzE0IDEwLjEgMTMuMSAxMSAxMiAxMUMxMC45IDExIDEwIDEwLjEgMTAgOUMxMCA4LjkgMTAuOSA4IDEyIDhaTTEyIDJDMTUuMzEgMiAxOCA0LjY5IDE4IDhDMTggMTIuNSAxMiAyMiAxMiAyMkM2IDEyLjUgNiA4IDYgOEM2IDQuNjkgOC42OSAyIDEyIDJaIiBmaWxsPSIjMzMzIi8+Cjwvc3ZnPgo=)';
                    container.style.backgroundSize = '18px 18px';
                    container.style.backgroundRepeat = 'no-repeat';
                    container.style.backgroundPosition = 'center';
                    container.style.width = '34px';
                    container.style.height = '34px';
                    container.style.cursor = 'pointer';
                    container.style.border = '2px solid rgba(0,0,0,0.2)';
                    container.style.borderRadius = '2px';
                    container.style.marginTop = '2px';
                    container.style.lineHeight = '30px';
                    container.style.textAlign = 'center';
                    container.style.fontSize = '18px';
                    container.style.fontWeight = 'bold';
                    container.style.boxShadow = 'none';
                    container.title = 'Show All Devices';
                    
                    container.onclick = function() {
                        fitAllDevices();
                    };
                    
                    return container;
                },
                
                onRemove: function(map) {
                    // Nothing to do here
                }
            });
            
            // Add the control to the map (positioned below zoom controls)
            map.addControl(new LocationControl({ position: 'topleft' }));
        }
        
        // Function to fit all devices in view
        function fitAllDevices() {
            const allMarkers = Object.values(markers);
            
            if (allMarkers.length === 0) {
                // No devices found, show notification
                showNotification('No active devices found', 'warning');
                return;
            }
            
            if (allMarkers.length === 1) {
                // Only one device, center on it
                const marker = allMarkers[0];
                window.map.setView(marker.getLatLng(), 15);
                marker.openPopup();
                return;
            }
            
            // Multiple devices, fit bounds to show all
            const group = new L.featureGroup(allMarkers);
            window.map.fitBounds(group.getBounds().pad(0.1)); // Add 10% padding
            
            showNotification(`Showing all ${allMarkers.length} devices`, 'success');
        }
        
        // Function to show notifications
        function showNotification(message, type = 'info') {
            // Remove existing notification if any
            const existingNotification = document.getElementById('map-notification');
            if (existingNotification) {
                existingNotification.remove();
            }
            
            // Create notification element
            const notification = document.createElement('div');
            notification.id = 'map-notification';
            notification.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                padding: 12px 20px;
                border-radius: 6px;
                color: white;
                font-weight: 500;
                z-index: 1000;
                box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                transition: all 0.3s ease;
                max-width: 300px;
            `;
            
            // Set background color based on type
            switch(type) {
                case 'success':
                    notification.style.backgroundColor = '#10b981';
                    break;
                case 'warning':
                    notification.style.backgroundColor = '#f59e0b';
                    break;
                case 'error':
                    notification.style.backgroundColor = '#ef4444';
                    break;
                default:
                    notification.style.backgroundColor = '#3b82f6';
            }
            
            notification.textContent = message;
            document.body.appendChild(notification);
            
            // Auto remove after 3 seconds
            setTimeout(() => {
                if (notification.parentNode) {
                    notification.style.opacity = '0';
                    notification.style.transform = 'translateX(100%)';
                    setTimeout(() => {
                        notification.remove();
                    }, 300);
                }
            }, 3000);
        }
        
        // Load configuration first, then initialize map
        loadMapConfiguration().then(() => {
            // Initialize map with configured center
            const map = L.map('map').setView(mapCenter, 13);
            window.map = map; // Make map globally accessible
        
            // Add OpenStreetMap tiles
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
                maxZoom: 19
            }).addTo(map);
            
            // Add custom location button
            addLocationButton(map);
            
            devicePanel.init(focusDevice);
            deviceHistory.init();
            
            // Now that map is initialized with correct center, start fetching locations
            fetchLocations();
            
            // Follow moving devices: they report about every 10 seconds
            setInterval(fetchLocations, 10000);
        });

        // Store markers by deviceId
        const markers = {};
        let isFirstLoad = true;
        
        // Load avatar icons
        let avatarIcons = {};
        fetch('/api/devices/avatar-icons')
            .then(res => res.json())
            .then(data => {
                if (data.icons) {
                    data.icons.forEach(icon => {
                        avatarIcons[icon.id] = icon;
                    });
                    devicePanel.render();
                    
                    // Load user avatar after icons are loaded
                    loadUserAvatar();
                }
            })
            .catch(err => console.error('Failed to load avatar icons:', err));
        
        // Color palette for different devices
        const colors = [
            '#FF6B6B', '#4ECDC4', '#45B7D1', '#FFA07A', '#98D8C8',
            '#F7DC6F', '#BB8FCE', '#85C1E2', '#F8B739', '#52B788'
        ];
        
        // Map device IDs to consistent color indices
        const deviceColorMap = {};
        let colorIndex = 0;
        
        // Get color for device (consistent across updates)
        function getDeviceColor(deviceId) {
            if (!deviceColorMap[deviceId]) {
                deviceColorMap[deviceId] = colorIndex++;
            }
            return colors[deviceColorMap[deviceId] % colors.length];
        }
        
        // Create custom icon with avatar
        function createAvatarIcon(avatar, isStale) {
            const opacity = isStale ? 0.5 : 1.0;
            let iconHtml = '';
            
            if (avatar && avatar.type === 'upload' && avatar.url) {
                // Uploaded image
                iconHtml = `<div style="
                    width: 40px;
                    height: 40px;
                    border-radius: 50%;
                    border: 3px solid white;
                    box-shadow: 0 2px 5px rgba(0,0,0,0.3);
                    opacity: ${opacity};
                    overflow: hidden;
                    background: white;
                ">
                    <img src="${avatar.url}" style="width: 100%; height: 100%; object-fit: cover;" />
                </div>`;
            } else if (avatar && avatar.type === 'icon' && avatar.value && avatarIcons[avatar.value]) {
                // Emoji icon
                const iconData = avatarIcons[avatar.value];
                iconHtml = `<div style="
                    background-color: ${iconData.color};
                    width: 40px;
                    height: 40px;
                    border-radius: 50%;
                    border: 3px solid white;
                    box-shadow: 0 2px 5px rgba(0,0,0,0.3);
                    opacity: ${opacity};
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    font-size: 24px;
                ">${iconData.emoji}</div>`;
            } else {
                // Default colored marker
                iconHtml = `<div style="
                    background-color: #3498db;
                    width: 24px;
                    height: 24px;
                    border-radius: 50%;
                    border: 3px solid white;
                    box-shadow: 0 2px 5px rgba(0,0,0,0.3);
                    opacity: ${opacity};
                "></div>`;
            }
            
            return L.divIcon({
                className: 'custom-marker',
                html: iconHtml,
                iconSize: [40, 40],
                iconAnchor: [20, 20]
            });
        }
        
        // Keep old function for backward compatibility
        function createColoredIcon(color, isStale) {
            const opacity = isStale ? 0.5 : 1.0;
            return L.divIcon({
                className: 'custom-marker',
                html: `<div style="
                    background-color: ${color};
                    width: 24px;
                    height: 24px;
                    border-radius: 50%;
                    border: 3px solid white;
                    box-shadow: 0 2px 5px rgba(0,0,0,0.3);
                    opacity: ${opacity};
                "></div>`,
                iconSize: [24, 24],
                iconAnchor: [12, 12]
            });
        }
        
        function createPopup(location) {
            return `<b>${escapeHtml(location.name)}</b><br>` +
                `<span class="device-status ${location.status}">${DEVICE_STATUS_LABELS[location.status]}</span>, seen ${formatTimeAgo(location.lastSeen)}<br>` +
                `Battery: ${location.batteryLevel ?? '-'}%`;
        }
        
        // Show a device chosen in the list on the map
        function focusDevice(device) {
            const marker = markers[device.deviceId];
            if (!marker) {
                showNotification('This device has not sent a location yet', 'warning');
                return;
            }
            openDrawer(marker.locationData);
            fitBesideDrawer(L.latLngBounds([marker.getLatLng()]), 16);
        }
        
        // Fetch and display device locations
        async function fetchLocations() {
            try {
                const response = await fetch('/api/locations', { headers: { 'Accept': 'application/json' } });
                
                if (response.status === 401) {
                    window.location.href = '/login';
                    return;
                }
                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}`);
                }
                
                const data = await response.json();
                devicePanel.update([...data.locations, ...data.withoutLocation]);
                
                // Remove markers of devices that no longer exist
                const currentIds = new Set(data.locations.map(l => l.deviceId));
                Object.keys(markers).filter(id => !currentIds.has(id)).forEach(id => {
                    markers[id].remove();
                    delete markers[id];
                });
                
                data.locations.forEach(location => {
                    const position = [location.latitude, location.longitude];
                    const icon = createAvatarIcon(location.avatar, location.isStale);
                    let marker = markers[location.deviceId];
                    
                    if (marker) {
                        marker.setLatLng(position).setIcon(icon).setPopupContent(createPopup(location));
                    } else {
                        marker = L.marker(position, { icon }).addTo(window.map).bindPopup(createPopup(location));
                        marker.on('click', () => {
                            devicePanel.select(marker.locationData.deviceId);
                            openDrawer(marker.locationData);
                        });
                        markers[location.deviceId] = marker;
                    }
                    
                    marker.locationData = location;
                });
                
                // Keep the open details and today's route up to date
                const shown = data.locations.find(l => l.deviceId === currentDeviceId);
                if (shown && drawer.classList.contains('open')) {
                    populateDrawer(shown);
                }
                deviceHistory.onLocations(data.locations);
                
                // On first load, frame the reachable devices, or all of them if none is reachable
                if (isFirstLoad && data.locations.length > 0) {
                    const reachable = data.locations.filter(l => l.status !== 'offline');
                    const framed = reachable.length > 0 ? reachable : data.locations;
                    window.map.fitBounds(framed.map(l => [l.latitude, l.longitude]), { padding: [50, 50], maxZoom: 15 });
                    isFirstLoad = false;
                }
            } catch (error) {
                console.error('Error fetching locations:', error);
                devicePanel.failed();
            }
        }
        
        // Drawer functionality
        const drawer = document.getElementById('info-drawer');
        const overlay = document.getElementById('drawer-overlay');
        const closeBtn = document.getElementById('close-drawer');
        const manualUpdateBtn = document.getElementById('manual-update-btn');
        const updateBtnText = document.getElementById('update-btn-text');
        const updateMessage = document.getElementById('update-message');
        
        // Store current device ID for manual update
        let currentDeviceId = null;
        
        // Open drawer with device data
        function openDrawer(deviceData) {
            // Store device ID for manual update
            currentDeviceId = deviceData.deviceId;
            
            // Reset update message
            updateMessage.className = 'update-message';
            updateMessage.textContent = '';
            
            // Enable update button
            manualUpdateBtn.disabled = false;
            updateBtnText.textContent = 'Request Update';
            
            // Remove any existing spinner
            const existingSpinner = manualUpdateBtn.querySelector('.spinner');
            if (existingSpinner) {
                existingSpinner.remove();
            }
            
            populateDrawer(deviceData);
            deviceCommands.setDevice(deviceData);
            
            deviceHistory.setDevice(deviceData);
            if (document.getElementById('history-tab').classList.contains('active')) {
                deviceHistory.open();
            }
            
            // Open drawer and show overlay
            drawer.classList.add('open');
            overlay.classList.add('visible');
        }
        
        // Fill the drawer with the latest data of a device
        function populateDrawer(deviceData) {
            // Populate device name
            document.getElementById('drawer-device-name').textContent = deviceData.name || 'Unknown Device';
            
            // Populate avatar
            const drawerAvatar = document.getElementById('drawer-avatar');
            if (deviceData.avatar) {
                if (deviceData.avatar.type === 'upload' && deviceData.avatar.url) {
                    drawerAvatar.innerHTML = `<img src="${deviceData.avatar.url}" alt="${escapeHtml(deviceData.name)}" />`;
                    drawerAvatar.style.background = 'white';
                } else if (deviceData.avatar.type === 'icon' && deviceData.avatar.value && avatarIcons[deviceData.avatar.value]) {
                    const iconData = avatarIcons[deviceData.avatar.value];
                    drawerAvatar.innerHTML = iconData.emoji;
                    drawerAvatar.style.background = iconData.color;
                } else {
                    drawerAvatar.innerHTML = '👤';
                    drawerAvatar.style.background = '#3498db';
                }
            } else {
                drawerAvatar.innerHTML = '👤';
                drawerAvatar.style.background = '#3498db';
            }
            
            // Populate location data
            document.getElementById('drawer-latitude').textContent = deviceData.latitude.toFixed(6);
            document.getElementById('drawer-longitude').textContent = deviceData.longitude.toFixed(6);
            document.getElementById('drawer-accuracy').textContent = deviceData.accuracy ? `${deviceData.accuracy.toFixed(1)} m` : 'N/A';
            
            // Populate battery level
            const batteryLevel = deviceData.batteryLevel || 0;
            document.getElementById('drawer-battery-text').textContent = `${batteryLevel}%`;
            
            const batteryBar = document.getElementById('drawer-battery-bar');
            batteryBar.style.width = `${batteryLevel}%`;
            
            // Set battery color based on level
            batteryBar.className = 'battery-fill';
            if (batteryLevel > 50) {
                batteryBar.classList.add('high');
            } else if (batteryLevel > 20) {
                batteryBar.classList.add('medium');
            } else {
                batteryBar.classList.add('low');
            }
            
            // Populate signal strength
            const signalStrength = deviceData.signalStrength;
            document.getElementById('drawer-signal').textContent = signalStrength ? `${signalStrength} dBm` : '-';
            
            // Populate status
            const statusElement = document.getElementById('drawer-status');
            const statusClass = { online: 'status-active', late: 'status-stale', offline: 'status-inactive' }[deviceData.status];
            statusElement.innerHTML = `<span class="status-badge ${statusClass}">${DEVICE_STATUS_LABELS[deviceData.status]}</span>`;
            
            // Populate timestamp
            const timestamp = deviceData.lastUpdate;
            const date = new Date(timestamp);
            document.getElementById('drawer-timestamp').textContent = date.toLocaleString();
            
            document.getElementById('drawer-time-ago').textContent = formatTimeAgo(deviceData.lastSeen);
            
            // Populate device info
            document.getElementById('drawer-ip-address').textContent = deviceData.ipAddress || 'N/A';
            document.getElementById('drawer-device-model').textContent = deviceData.deviceModel || 'N/A';
            document.getElementById('drawer-device-brand').textContent = deviceData.deviceBrand || 'N/A';
            document.getElementById('drawer-os-version').textContent = deviceData.osVersion || 'N/A';
            document.getElementById('drawer-app-version').textContent = deviceData.appVersion || 'N/A';
            document.getElementById('drawer-device-id').textContent = deviceData.deviceId || 'N/A';
            document.getElementById('drawer-serial-number').textContent = deviceData.serialNumber || 'N/A';
            
            // Phone number (show only if available)
            const phoneNumberItem = document.getElementById('phone-number-item');
            if (deviceData.phoneNumber) {
                phoneNumberItem.style.display = 'flex';
                document.getElementById('drawer-phone-number').textContent = deviceData.phoneNumber;
            } else {
                phoneNumberItem.style.display = 'none';
            }
        }
        
        // Close drawer
        function closeDrawer() {
            drawer.classList.remove('open');
            overlay.classList.remove('visible');
            deviceHistory.close();
            deviceCommands.close();
            devicePanel.select(null);
        }
        
        // Drawer tab functionality
        function initializeDrawerTabs() {
            const tabBtns = document.querySelectorAll('.drawer-tab-btn');
            const tabContents = document.querySelectorAll('.drawer-tab-content');
            
            tabBtns.forEach(btn => {
                btn.addEventListener('click', () => {
                    const tabName = btn.dataset.tab;
                    
                    // Update tab buttons
                    tabBtns.forEach(b => {
                        b.classList.remove('active');
                        b.style.borderBottomColor = 'transparent';
                        b.style.background = 'none';
                        b.style.color = '#6c757d';
                    });
                    btn.classList.add('active');
                    btn.style.borderBottomColor = '#4299e1';
                    btn.style.background = 'white';
                    btn.style.color = '#495057';
                    
                    // Update tab content
                    tabContents.forEach(content => {
                        content.classList.remove('active');
                    });
                    document.getElementById(tabName + '-tab').classList.add('active');
                    
                    // The route is on the map only while its tab is open
                    if (tabName === 'history') {
                        deviceHistory.open();
                    } else {
                        deviceHistory.close();
                    }
                });
                
                // Add hover effects
                btn.addEventListener('mouseenter', () => {
                    if (!btn.classList.contains('active')) {
                        btn.style.background = '#f1f3f4';
                        btn.style.color = '#495057';
                    }
                });
                
                btn.addEventListener('mouseleave', () => {
                    if (!btn.classList.contains('active')) {
                        btn.style.background = 'none';
                        btn.style.color = '#6c757d';
                    }
                });
            });
            
            // Set initial active tab state
            const activeTab = document.querySelector('.drawer-tab-btn.active');
            if (activeTab) {
                activeTab.style.borderBottomColor = '#4299e1';
                activeTab.style.background = 'white';
                activeTab.style.color = '#495057';
            }
        }
        
        // Initialize drawer tabs when page loads
        document.addEventListener('DOMContentLoaded', function() {
            initializeDrawerTabs();
        });
        
        // Close button click handler
        closeBtn.addEventListener('click', closeDrawer);
        
        // Overlay click handler (click outside drawer to close)
        overlay.addEventListener('click', closeDrawer);
        
        // Manual update button click handler
        manualUpdateBtn.addEventListener('click', async () => {
            if (!currentDeviceId) {
                return;
            }
            
            // Disable button and show loading state
            manualUpdateBtn.disabled = true;
            updateBtnText.textContent = 'Requesting...';
            
            // Add spinner
            const spinner = document.createElement('div');
            spinner.className = 'spinner';
            manualUpdateBtn.insertBefore(spinner, updateBtnText);
            
            // Hide any previous messages
            updateMessage.className = 'update-message';
            updateMessage.textContent = '';
            
            try {
                // Get CSRF token from meta tag
                const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
                
                // Call the manual update API endpoint
                const response = await fetch(`/api/devices/${encodeURIComponent(currentDeviceId)}/update`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    }
                });
                
                const data = await response.json();
                
                if (response.ok && data.success) {
                    // Show success message
                    updateMessage.className = 'update-message success';
                    updateMessage.textContent = 'Update request sent successfully!';
                    
                    // Re-enable button after 2 seconds
                    setTimeout(() => {
                        manualUpdateBtn.disabled = false;
                        updateBtnText.textContent = 'Request Update';
                        spinner.remove();
                    }, 2000);
                } else {
                    // Show error message
                    updateMessage.className = 'update-message error';
                    updateMessage.textContent = data.message || 'Failed to send update request';
                    
                    // Re-enable button
                    manualUpdateBtn.disabled = false;
                    updateBtnText.textContent = 'Request Update';
                    spinner.remove();
                }
            } catch (error) {
                console.error('Error triggering manual update:', error);
                
                // Show error message
                updateMessage.className = 'update-message error';
                updateMessage.textContent = 'Network error. Please try again.';
                
                // Re-enable button
                manualUpdateBtn.disabled = false;
                updateBtnText.textContent = 'Request Update';
                
                // Remove spinner
                const existingSpinner = manualUpdateBtn.querySelector('.spinner');
                if (existingSpinner) {
                    existingSpinner.remove();
                }
            }
        });
    </script>
    
    <!-- Profile Settings Modal -->
    <div id="profile-modal" style="
        position: fixed;
        top: 0;
        left: 0;
        width: 100vw;
        height: 100vh;
        background: rgba(0, 0, 0, 0.5);
        z-index: 2000;
        display: none;
        align-items: center;
        justify-content: center;
    ">
        <div style="
            background: white;
            border-radius: 12px;
            width: 90%;
            max-width: 500px;
            max-height: 80vh;
            overflow: hidden;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        ">
            <!-- Modal Header -->
            <div style="
                padding: 18px 20px;
                background: white;
                border-bottom: 1px solid #e1e5e9;
                display: flex;
                justify-content: space-between;
                align-items: center;
            ">
                <h2 style="margin: 0; font-size: 15px; font-weight: 600; color: #2d3748;">Profile Settings</h2>
                <button id="close-profile-modal" style="
                    background: none;
                    border: none;
                    color: #a0aec0;
                    font-size: 22px;
                    cursor: pointer;
                    padding: 4px;
                    width: 32px;
                    height: 32px;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    border-radius: 4px;
                    transition: color 0.2s, transform 0.3s ease;
                    transform: rotate(0deg);
                " onmouseover="this.style.color='#ef4444'; this.style.transform='rotate(90deg)'" onmouseout="this.style.color='#a0aec0'; this.style.transform='rotate(0deg)'">
                    ×
                </button>
            </div>
            
            <!-- Tab Navigation -->
            <div style="
                display: flex;
                background: #f8f9fa;
                border-bottom: 1px solid #e9ecef;
            ">
                <button class="tab-btn active" data-tab="profile" style="
                    flex: 1;
                    padding: 12px;
                    background: none;
                    border: none;
                    cursor: pointer;
                    font-size: 13px;
                    font-weight: 500;
                    color: #6c757d;
                    border-bottom: 2px solid transparent;
                    transition: all 0.2s;
                ">Profile</button>
                <button class="tab-btn" data-tab="settings" style="
                    flex: 1;
                    padding: 12px;
                    background: none;
                    border: none;
                    cursor: pointer;
                    font-size: 13px;
                    font-weight: 500;
                    color: #6c757d;
                    border-bottom: 2px solid transparent;
                    transition: all 0.2s;
                ">Settings</button>
                <button class="tab-btn" data-tab="devices" style="
                    flex: 1;
                    padding: 12px;
                    background: none;
                    border: none;
                    cursor: pointer;
                    font-size: 13px;
                    font-weight: 500;
                    color: #6c757d;
                    border-bottom: 2px solid transparent;
                    transition: all 0.2s;
                ">Devices</button>
            </div>
            
            <!-- Tab Content -->
            <div style="padding: 20px; max-height: 400px; overflow-y: auto;">
                <!-- Profile Tab -->
                <div id="profile-tab" class="tab-content">
                    <div style="text-align: center; margin-bottom: 20px;">
                        <div id="profile-avatar" style="
                            width: 60px;
                            height: 60px;
                            border-radius: 50%;
                            background: #4299e1;
                            display: flex;
                            align-items: center;
                            justify-content: center;
                            margin: 0 auto 12px;
                            color: white;
                            font-size: 24px;
                            cursor: pointer;
                            transition: transform 0.2s, background 0.2s;
                            position: relative;
                        " onclick="openAvatarPicker()" onmouseover="this.style.transform='scale(1.05)'; this.style.background='#3182ce'" onmouseout="this.style.transform='scale(1)'; this.style.background='#4299e1'">
                            👤
                            <div style="
                                position: absolute;
                                bottom: -2px;
                                right: -2px;
                                width: 24px;
                                height: 24px;
                                background: #4299e1;
                                border-radius: 50%;
                                display: flex;
                                align-items: center;
                                justify-content: center;
                                color: white;
                                font-size: 12px;
                                border: 2px solid white;
                            ">✏️</div>
                        </div>
                        <h3 style="margin: 0 0 4px; color: #2c3e50; font-size: 16px; font-weight: 600;">{{ Auth::user()->username }}</h3>
                        <p style="margin: 0; color: #6c757d; font-size: 12px;">{{ Auth::user()->email }}</p>
                    </div>
                    
                    <form id="profile-form">
                        <div style="margin-bottom: 16px;">
                            <label style="display: block; margin-bottom: 6px; font-weight: 500; color: #495057; font-size: 12px;">Username</label>
                            <input type="text" id="profile-username" value="{{ Auth::user()->username }}" style="
                                width: 100%;
                                padding: 10px 12px;
                                border: 1px solid #dee2e6;
                                border-radius: 6px;
                                font-size: 13px;
                                transition: border-color 0.2s, box-shadow 0.2s;
                            " onfocus="this.style.borderColor='#4299e1'; this.style.boxShadow='0 0 0 3px rgba(66, 153, 225, 0.1)'" onblur="this.style.borderColor='#dee2e6'; this.style.boxShadow='none'">
                        </div>
                        
                        <div style="margin-bottom: 20px;">
                            <label style="display: block; margin-bottom: 6px; font-weight: 500; color: #495057; font-size: 12px;">Email</label>
                            <input type="email" id="profile-email" value="{{ Auth::user()->email }}" style="
                                width: 100%;
                                padding: 10px 12px;
                                border: 1px solid #dee2e6;
                                border-radius: 6px;
                                font-size: 13px;
                                transition: border-color 0.2s, box-shadow 0.2s;
                            " onfocus="this.style.borderColor='#4299e1'; this.style.boxShadow='0 0 0 3px rgba(66, 153, 225, 0.1)'" onblur="this.style.borderColor='#dee2e6'; this.style.boxShadow='none'">
                        </div>
                        
                        <div style="margin-bottom: 20px;">
                            <label style="display: block; margin-bottom: 6px; font-weight: 500; color: #495057; font-size: 12px;">License Key</label>
                            <div style="position: relative;">
                                <input type="text" id="profile-license-key" value="{{ Auth::user()->license_key ?? 'Not generated' }}" readonly style="
                                    width: 100%;
                                    padding: 10px 40px 10px 12px;
                                    border: 1px solid #dee2e6;
                                    border-radius: 6px;
                                    font-size: 12px;
                                    background: #f8f9fa;
                                    color: #495057;
                                    font-family: 'Courier New', monospace;
                                    font-weight: 600;
                                    letter-spacing: 1px;
                                ">
                                <button type="button" id="copy-license-btn" onclick="copyLicenseKey()" style="
                                    position: absolute;
                                    right: 8px;
                                    top: 50%;
                                    transform: translateY(-50%);
                                    background: #4299e1;
                                    color: white;
                                    border: none;
                                    padding: 6px 12px;
                                    border-radius: 4px;
                                    font-size: 11px;
                                    cursor: pointer;
                                    transition: background 0.2s;
                                " onmouseover="this.style.background='#3182ce'" onmouseout="this.style.background='#4299e1'">
                                    📋 Copy
                                </button>
                            </div>
                            <p style="margin: 6px 0 0; font-size: 11px; color: #6c757d;">
                                Use this license key to register devices in the Android app (max 10 devices)
                            </p>
                        </div>
                        
                        <div style="text-align: right;">
                            <button type="submit" style="
                                background: #4299e1;
                                color: white;
                                border: none;
                                padding: 10px 20px;
                                border-radius: 6px;
                                font-size: 13px;
                                font-weight: 500;
                                cursor: pointer;
                                transition: background 0.2s;
                            " onmouseover="this.style.background='#3182ce'" onmouseout="this.style.background='#4299e1'">
                                Update Profile
                            </button>
                        </div>
                    </form>
                </div>
                
                <!-- Settings Tab -->
                <div id="settings-tab" class="tab-content" style="display: none;">
                    <h4 style="margin: 0 0 16px; color: #2c3e50; font-size: 16px; font-weight: 500;">Change Password</h4>
                    
                    <form id="password-form">
                        <div style="margin-bottom: 16px;">
                            <label style="display: block; margin-bottom: 6px; font-weight: 500; color: #495057; font-size: 12px;">Current Password</label>
                            <input type="password" id="current-password" style="
                                width: 100%;
                                padding: 10px 12px;
                                border: 1px solid #dee2e6;
                                border-radius: 6px;
                                font-size: 13px;
                                transition: border-color 0.2s, box-shadow 0.2s;
                            " onfocus="this.style.borderColor='#4299e1'; this.style.boxShadow='0 0 0 3px rgba(66, 153, 225, 0.1)'" onblur="this.style.borderColor='#dee2e6'; this.style.boxShadow='none'">
                        </div>
                        
                        <div style="margin-bottom: 16px;">
                            <label style="display: block; margin-bottom: 6px; font-weight: 500; color: #495057; font-size: 12px;">New Password</label>
                            <input type="password" id="new-password" style="
                                width: 100%;
                                padding: 10px 12px;
                                border: 1px solid #dee2e6;
                                border-radius: 6px;
                                font-size: 13px;
                                transition: border-color 0.2s, box-shadow 0.2s;
                            " onfocus="this.style.borderColor='#4299e1'; this.style.boxShadow='0 0 0 3px rgba(66, 153, 225, 0.1)'" onblur="this.style.borderColor='#dee2e6'; this.style.boxShadow='none'">
                        </div>
                        
                        <div style="margin-bottom: 20px;">
                            <label style="display: block; margin-bottom: 6px; font-weight: 500; color: #495057; font-size: 12px;">Confirm New Password</label>
                            <input type="password" id="confirm-password" style="
                                width: 100%;
                                padding: 10px 12px;
                                border: 1px solid #dee2e6;
                                border-radius: 6px;
                                font-size: 13px;
                                transition: border-color 0.2s, box-shadow 0.2s;
                            " onfocus="this.style.borderColor='#4299e1'; this.style.boxShadow='0 0 0 3px rgba(66, 153, 225, 0.1)'" onblur="this.style.borderColor='#dee2e6'; this.style.boxShadow='none'">
                        </div>
                        
                        <div style="text-align: right;">
                            <button type="submit" style="
                                background: #4299e1;
                                color: white;
                                border: none;
                                padding: 10px 20px;
                                border-radius: 6px;
                                font-size: 13px;
                                font-weight: 500;
                                cursor: pointer;
                                transition: background 0.2s;
                            " onmouseover="this.style.background='#3182ce'" onmouseout="this.style.background='#4299e1'">
                                Change Password
                            </button>
                        </div>
                    </form>
                <div id="app-password-section" style="margin-top: 28px; padding-top: 20px; border-top: 1px solid #e9ecef;">
                    <h4 style="margin: 0 0 6px; color: #2c3e50; font-size: 16px; font-weight: 500;">App password</h4>
                    <p id="app-password-status" style="margin: 0 0 16px; color: #6c757d; font-size: 12px; line-height: 1.5;">
                        Needed to set up LocaFam on a child's phone and to unlock a locked phone on the phone itself.
                    </p>
                    <form id="app-password-form" class="app-password-form">
                        <label for="app-password-account">Your account password</label>
                        <input type="password" id="app-password-account" autocomplete="current-password" required>
                        <label for="app-password-new">New app password (at least 6 characters)</label>
                        <input type="password" id="app-password-new" autocomplete="new-password" minlength="6" required>
                        <label for="app-password-confirm">Confirm app password</label>
                        <input type="password" id="app-password-confirm" autocomplete="new-password" minlength="6" required>
                        <div class="update-message" id="app-password-result"></div>
                        <div style="text-align: right;">
                            <button type="submit" class="update-button" style="width: auto; display: inline-flex;">Save app password</button>
                        </div>
                    </form>
                </div>
                </div>
                
                <!-- Devices Tab -->
                <div id="devices-tab" class="tab-content" style="display: none;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
                        <h4 style="margin: 0; color: #2c3e50; font-size: 16px; font-weight: 500;">My Devices</h4>
                        <button id="refresh-devices" style="
                            background: #4299e1;
                            color: white;
                            border: none;
                            padding: 6px 12px;
                            border-radius: 4px;
                            font-size: 12px;
                            font-weight: 400;
                            cursor: pointer;
                            transition: background 0.2s;
                            display: flex;
                            align-items: center;
                            gap: 4px;
                        " onmouseover="this.style.background='#3182ce'" onmouseout="this.style.background='#4299e1'">
                            <span class="material-symbols-outlined" style="font-size: 18px; font-weight: 300;">refresh</span>
                            Refresh
                        </button>
                    </div>
                    
                    <div id="devices-list">
                        <!-- Devices will be loaded here -->
                        <div style="text-align: center; padding: 20px; color: #6c757d;">
                            Loading devices...
                        </div>
                    </div>
                    
                    <!-- Pending Approvals -->
                    <div id="pending-approvals" style="margin-top: 20px;">
                        <h5 style="margin: 0 0 12px; color: #2c3e50; font-weight: 500;">Pending Device Approvals</h5>
                        <div id="pending-list">
                            <!-- Pending devices will be loaded here -->
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Avatar Picker Modal -->
    <div id="avatar-picker-modal" style="
        position: fixed;
        top: 0;
        left: 0;
        width: 100vw;
        height: 100vh;
        background: rgba(0, 0, 0, 0.5);
        z-index: 2001;
        display: none;
        align-items: center;
        justify-content: center;
    ">
        <div style="
            background: white;
            border-radius: 12px;
            width: 90%;
            max-width: 500px;
            max-height: 70vh;
            overflow: hidden;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        ">
            <!-- Modal Header -->
            <div style="
                padding: 18px 20px;
                background: white;
                border-bottom: 1px solid #e1e5e9;
                display: flex;
                justify-content: space-between;
                align-items: center;
            ">
                <h3 style="margin: 0; font-size: 15px; font-weight: 600; color: #2d3748;">Choose Avatar</h3>
                <button id="close-avatar-picker" style="
                    background: none;
                    border: none;
                    color: #a0aec0;
                    font-size: 22px;
                    cursor: pointer;
                    padding: 4px;
                    width: 32px;
                    height: 32px;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    border-radius: 4px;
                    transition: color 0.2s, transform 0.3s ease;
                    transform: rotate(0deg);
                " onmouseover="this.style.color='#ef4444'; this.style.transform='rotate(90deg)'" onmouseout="this.style.color='#a0aec0'; this.style.transform='rotate(0deg)'">
                    ×
                </button>
            </div>
            
            <!-- Avatar Grid -->
            <div style="padding: 20px; max-height: 400px; overflow-y: auto; background: #f8f9fa;">
                <div id="avatar-grid" style="
                    display: grid;
                    grid-template-columns: repeat(auto-fill, minmax(70px, 1fr));
                    gap: 10px;
                    justify-items: center;
                ">
                    <!-- Avatar options will be loaded here -->
                </div>
            </div>
        </div>
    </div>

    <script>
        // Floating menu functionality
        const userAvatarBtn = document.getElementById('user-avatar-btn');
        const userDropdown = document.getElementById('user-dropdown');
        const profileSettingsBtn = document.getElementById('profile-settings-btn');
        const profileModal = document.getElementById('profile-modal');
        const closeProfileModal = document.getElementById('close-profile-modal');
        
        // Toggle dropdown
        userAvatarBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            const isVisible = userDropdown.style.visibility === 'visible';
            
            if (isVisible) {
                userDropdown.style.opacity = '0';
                userDropdown.style.visibility = 'hidden';
                userDropdown.style.transform = 'translateY(-10px)';
            } else {
                userDropdown.style.opacity = '1';
                userDropdown.style.visibility = 'visible';
                userDropdown.style.transform = 'translateY(0)';
            }
        });
        
        // Close dropdown when clicking outside
        document.addEventListener('click', () => {
            userDropdown.style.opacity = '0';
            userDropdown.style.visibility = 'hidden';
            userDropdown.style.transform = 'translateY(-10px)';
        });
        
        // Open profile modal
        profileSettingsBtn.addEventListener('click', () => {
            profileModal.style.display = 'flex';
            userDropdown.style.opacity = '0';
            userDropdown.style.visibility = 'hidden';
            userDropdown.style.transform = 'translateY(-10px)';
            loadDevices(); // Load devices when modal opens
            loadUserAvatar(); // Load user's current avatar
        });
        
        // Close profile modal
        closeProfileModal.addEventListener('click', () => {
            profileModal.style.display = 'none';
        });
        
        // Close modal when clicking outside
        profileModal.addEventListener('click', (e) => {
            if (e.target === profileModal) {
                profileModal.style.display = 'none';
            }
        });
        
        // Tab functionality
        const tabBtns = document.querySelectorAll('.tab-btn');
        const tabContents = document.querySelectorAll('.tab-content');
        
        tabBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                const tabName = btn.dataset.tab;
                
                // Update tab buttons
                tabBtns.forEach(b => {
                    b.classList.remove('active');
                    b.style.borderBottomColor = 'transparent';
                    b.style.background = 'none';
                    b.style.color = '#6c757d';
                });
                btn.classList.add('active');
                btn.style.borderBottomColor = '#4299e1';
                btn.style.background = 'white';
                btn.style.color = '#495057';
                
                // Update tab content
                tabContents.forEach(content => {
                    content.style.display = 'none';
                });
                document.getElementById(tabName + '-tab').style.display = 'block';
                
                // Load devices when devices tab is clicked
                if (tabName === 'devices') {
                    loadDevices();
                }
            });
            
            // Add hover effects
            btn.addEventListener('mouseenter', () => {
                if (!btn.classList.contains('active')) {
                    btn.style.background = '#f1f3f4';
                }
            });
            
            btn.addEventListener('mouseleave', () => {
                if (!btn.classList.contains('active')) {
                    btn.style.background = 'none';
                }
            });
        });
        
        // Set initial active tab state
        const activeTab = document.querySelector('.tab-btn.active');
        if (activeTab) {
            activeTab.style.borderBottomColor = '#4299e1';
            activeTab.style.background = 'white';
            activeTab.style.color = '#495057';
        }
        
        // Load devices function
        async function loadDevices() {
            const devicesList = document.getElementById('devices-list');
            const pendingList = document.getElementById('pending-list');
            
            try {
                const response = await fetch('/api/user/devices');
                const data = await response.json();
                
                if (data.devices) {
                    devicesList.innerHTML = '';
                    
                    if (data.devices.length === 0) {
                        devicesList.innerHTML = '<div style="text-align: center; padding: 20px; color: #6c757d;">No devices registered</div>';
                    } else {
                        data.devices.forEach(device => {
                            const deviceCard = createDeviceCard(device);
                            devicesList.appendChild(deviceCard);
                        });
                    }
                }
                
                // Load pending approvals (placeholder for now)
                pendingList.innerHTML = '<div style="text-align: center; padding: 20px; color: #6c757d; font-size: 12px;">No pending approvals</div>';
                
            } catch (error) {
                console.error('Error loading devices:', error);
                devicesList.innerHTML = '<div style="text-align: center; padding: 20px; color: #dc3545;">Error loading devices</div>';
            }
        }
        
        // Create device card
        function createDeviceCard(device) {
            const card = document.createElement('div');
            card.style.cssText = `
                border: 1px solid #e9ecef;
                border-radius: 4px;
                padding: 16px;
                margin-bottom: 12px;
                display: flex;
                justify-content: space-between;
                align-items: center;
                transition: box-shadow 0.2s;
            `;
            
            card.innerHTML = `
                <div style="display: flex; align-items: center; gap: 12px;">
                    <div style="
                        width: 40px;
                        height: 40px;
                        border-radius: 50%;
                        background: #f8f9fa;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        font-size: 18px;
                    ">${device.avatar?.type === 'icon' ? '📱' : '📱'}</div>
                    <div>
                        <div style="font-weight: 500; color: #2c3e50; font-size: 14px;" id="device-name-${escapeHtml(device.device_id)}">${escapeHtml(device.name)}</div>
                        <div style="font-size: 12px; color: #6c757d;">${device.device_id}</div>
                        <div style="font-size: 11px; color: ${device.is_active ? '#28a745' : '#dc3545'};">
                            ${device.is_active ? '● Active' : '● Inactive'}
                        </div>
                    </div>
                </div>
                <div style="display: flex; gap: 8px;">
                    <button onclick="requestDeviceUpdate(${escapeHtml(JSON.stringify(device.device_id))})" style="
                        background: none;
                        border: none;
                        color: #4CAF50;
                        padding: 8px;
                        border-radius: 50%;
                        cursor: pointer;
                        transition: background 0.2s;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        width: 32px;
                        height: 32px;
                    " onmouseover="this.style.background='rgba(76, 175, 80, 0.1)'" onmouseout="this.style.background='none'" title="Request location update">
                        <span class="material-symbols-outlined" style="font-size: 18px; font-weight: 300;">update</span>
                    </button>
                    <button onclick="generateVerificationCode(${escapeHtml(JSON.stringify(device.device_id))})" style="
                        background: none;
                        border: none;
                        color: #FF9800;
                        padding: 8px;
                        border-radius: 50%;
                        cursor: pointer;
                        transition: background 0.2s;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        width: 32px;
                        height: 32px;
                    " onmouseover="this.style.background='rgba(255, 152, 0, 0.1)'" onmouseout="this.style.background='none'" title="Generate verification code">
                        <span class="material-symbols-outlined" style="font-size: 18px; font-weight: 300;">vpn_key_alert</span>
                    </button>
                    <button onclick="editDevice(${escapeHtml(JSON.stringify(device.device_id))}, ${escapeHtml(JSON.stringify(device.name))})" style="
                        background: none;
                        border: none;
                        color: #2196F3;
                        padding: 8px;
                        border-radius: 50%;
                        cursor: pointer;
                        transition: background 0.2s;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        width: 32px;
                        height: 32px;
                    " onmouseover="this.style.background='rgba(33, 150, 243, 0.1)'" onmouseout="this.style.background='none'" title="Edit device name">
                        <span class="material-symbols-outlined" style="font-size: 18px; font-weight: 300;">edit</span>
                    </button>
                    <button onclick="deleteDevice(${escapeHtml(JSON.stringify(device.device_id))})" style="
                        background: none;
                        border: none;
                        color: #f44336;
                        padding: 8px;
                        border-radius: 50%;
                        cursor: pointer;
                        transition: background 0.2s;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        width: 32px;
                        height: 32px;
                    " onmouseover="this.style.background='rgba(244, 67, 54, 0.1)'" onmouseout="this.style.background='none'" title="Delete device">
                        <span class="material-symbols-outlined" style="font-size: 18px; font-weight: 300;">delete</span>
                    </button>
                </div>
            `;
            
            return card;
        }
        
        // Edit device function
        async function editDevice(deviceId, currentName) {
            const nameElement = document.getElementById(`device-name-${deviceId}`);
            
            // Create input field
            const input = document.createElement('input');
            input.type = 'text';
            input.value = currentName;
            input.style.cssText = `
                width: 100%;
                padding: 4px 8px;
                border: 1px solid #2196F3;
                border-radius: 4px;
                font-size: 14px;
                font-weight: 500;
                color: #2c3e50;
                background: white;
            `;
            
            // Replace name with input
            nameElement.innerHTML = '';
            nameElement.appendChild(input);
            input.focus();
            input.select();
            
            // Handle save on Enter or blur
            const saveEdit = async () => {
                const newName = input.value.trim();
                
                if (newName === '' || newName === currentName) {
                    // Cancel edit - restore original name
                    nameElement.textContent = currentName;
                    return;
                }
                
                try {
                    const response = await fetch(`/api/devices/${deviceId}/name`, {
                        method: 'PUT',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                        },
                        body: JSON.stringify({ name: newName })
                    });
                    
                    if (response.ok) {
                        nameElement.textContent = newName;
                        // Show success message briefly
                        const originalColor = nameElement.style.color;
                        nameElement.style.color = '#2196F3';
                        setTimeout(() => {
                            nameElement.style.color = originalColor;
                        }, 1000);
                    } else {
                        nameElement.textContent = currentName;
                        alert('Error updating device name');
                    }
                } catch (error) {
                    console.error('Error updating device name:', error);
                    nameElement.textContent = currentName;
                    alert('Error updating device name');
                }
            };
            
            // Save on Enter key
            input.addEventListener('keypress', (e) => {
                if (e.key === 'Enter') {
                    saveEdit();
                }
            });
            
            // Save on blur (click outside)
            input.addEventListener('blur', saveEdit);
            
            // Cancel on Escape key
            input.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    nameElement.textContent = currentName;
                }
            });
        }
        
        // Generate verification code function
        async function generateVerificationCode(deviceId) {
            const button = event.target.closest('button');
            const icon = button.querySelector('.material-symbols-outlined');
            
            // Show loading state
            button.disabled = true;
            button.style.opacity = '0.6';
            
            try {
                const response = await fetch(`/api/devices/${deviceId}/generate-code`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                    }
                });
                
                const data = await response.json();
                
                if (response.ok && data.success) {
                    // Show verification code modal
                    showVerificationCodeModal(data.verification_code, data.expires_at);
                } else {
                    alert(data.message || 'Failed to generate verification code');
                }
            } catch (error) {
                console.error('Error generating verification code:', error);
                alert('Error generating verification code');
            } finally {
                // Reset button state
                button.disabled = false;
                button.style.opacity = '1';
            }
        }
        
        // Show verification code modal
        function showVerificationCodeModal(code, expiresAt) {
            const modal = document.createElement('div');
            modal.style.cssText = `
                position: fixed;
                top: 0;
                left: 0;
                width: 100vw;
                height: 100vh;
                background: rgba(0, 0, 0, 0.5);
                z-index: 3000;
                display: flex;
                align-items: center;
                justify-content: center;
            `;
            
            const expiryTime = new Date(expiresAt).toLocaleTimeString();
            
            modal.innerHTML = `
                <div style="
                    background: white;
                    border-radius: 16px;
                    padding: 30px;
                    max-width: 400px;
                    text-align: center;
                    box-shadow: 0 20px 60px rgba(0,0,0,0.3);
                ">
                    <div style="
                        width: 60px;
                        height: 60px;
                        background: #FF9800;
                        border-radius: 50%;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        margin: 0 auto 20px;
                        color: white;
                        font-size: 24px;
                    ">🔑</div>
                    
                    <h3 style="margin: 0 0 10px; color: #2c3e50; font-weight: 500;">Verification Code</h3>
                    <p style="margin: 0 0 20px; color: #6c757d; font-size: 14px;">Use this code to delete the device from mobile app</p>
                    
                    <div style="
                        background: #f8f9fa;
                        border: 2px dashed #dee2e6;
                        border-radius: 8px;
                        padding: 20px;
                        margin: 20px 0;
                        font-family: 'Courier New', monospace;
                        font-size: 24px;
                        font-weight: bold;
                        color: #2c3e50;
                        letter-spacing: 2px;
                    ">${code}</div>
                    
                    <p style="margin: 0 0 20px; color: #e74c3c; font-size: 12px;">
                        ⏰ Expires at ${expiryTime}
                    </p>
                    
                    <div style="display: flex; gap: 10px; justify-content: center;">
                        <button onclick="copyToClipboard('${code}')" style="
                            background: #2196F3;
                            color: white;
                            border: none;
                            padding: 10px 20px;
                            border-radius: 4px;
                            font-size: 14px;
                            cursor: pointer;
                            transition: background 0.2s;
                        " onmouseover="this.style.background='#1976D2'" onmouseout="this.style.background='#2196F3'">
                            Copy Code
                        </button>
                        <button onclick="this.closest('.modal-overlay').remove()" style="
                            background: #6c757d;
                            color: white;
                            border: none;
                            padding: 10px 20px;
                            border-radius: 4px;
                            font-size: 14px;
                            cursor: pointer;
                            transition: background 0.2s;
                        " onmouseover="this.style.background='#5a6268'" onmouseout="this.style.background='#6c757d'">
                            Close
                        </button>
                    </div>
                </div>
            `;
            
            modal.className = 'modal-overlay';
            document.body.appendChild(modal);
            
            // Close on outside click
            modal.addEventListener('click', (e) => {
                if (e.target === modal) {
                    modal.remove();
                }
            });
        }
        
        // Copy to clipboard function
        function copyToClipboard(text) {
            navigator.clipboard.writeText(text).then(() => {
                // Show success feedback
                const button = event.target;
                const originalText = button.textContent;
                button.textContent = 'Copied!';
                button.style.background = '#4CAF50';
                
                setTimeout(() => {
                    button.textContent = originalText;
                    button.style.background = '#2196F3';
                }, 2000);
            }).catch(() => {
                alert('Failed to copy code');
            });
        }
        
        // Request device update function
        async function requestDeviceUpdate(deviceId) {
            const button = event.target.closest('button');
            const icon = button.querySelector('.material-symbols-outlined');
            
            // Show loading state
            button.disabled = true;
            button.style.opacity = '0.6';
            icon.style.animation = 'spin 1s linear infinite';
            
            try {
                const response = await fetch(`/api/devices/${deviceId}/update`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                    },
                    credentials: 'same-origin' // Include session cookies
                });
                
                if (response.ok) {
                    // Show success feedback
                    const originalColor = button.style.color;
                    button.style.color = '#2196F3';
                    
                    // Show success message
                    const successMsg = document.createElement('div');
                    successMsg.style.cssText = `
                        position: fixed;
                        top: 20px;
                        right: 20px;
                        background: #4CAF50;
                        color: white;
                        padding: 12px 20px;
                        border-radius: 4px;
                        z-index: 3000;
                        font-size: 14px;
                    `;
                    successMsg.textContent = 'Update request sent successfully';
                    document.body.appendChild(successMsg);
                    
                    setTimeout(() => {
                        button.style.color = originalColor;
                        if (document.body.contains(successMsg)) {
                            document.body.removeChild(successMsg);
                        }
                    }, 3000);
                } else {
                    // Show error
                    const errorMsg = document.createElement('div');
                    errorMsg.style.cssText = `
                        position: fixed;
                        top: 20px;
                        right: 20px;
                        background: #f44336;
                        color: white;
                        padding: 12px 20px;
                        border-radius: 4px;
                        z-index: 3000;
                        font-size: 14px;
                    `;
                    errorMsg.textContent = 'Failed to send update request';
                    document.body.appendChild(errorMsg);
                    
                    setTimeout(() => {
                        if (document.body.contains(errorMsg)) {
                            document.body.removeChild(errorMsg);
                        }
                    }, 3000);
                }
            } catch (error) {
                console.error('Error requesting device update:', error);
                alert('Error requesting device update');
            } finally {
                // Reset button state
                button.disabled = false;
                button.style.opacity = '1';
                icon.style.animation = 'none';
            }
        }
        
        // Delete device function
        async function deleteDevice(deviceId) {
            if (!confirm('Are you sure you want to delete this device?')) {
                return;
            }
            
            try {
                const response = await fetch(`/api/devices/${deviceId}`, {
                    method: 'DELETE',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                    }
                });
                
                if (response.ok) {
                    loadDevices(); // Reload devices list
                    // Show success message
                    const successMsg = document.createElement('div');
                    successMsg.style.cssText = `
                        position: fixed;
                        top: 20px;
                        right: 20px;
                        background: #2196F3;
                        color: white;
                        padding: 12px 20px;
                        border-radius: 4px;
                        z-index: 3000;
                        font-size: 14px;
                    `;
                    successMsg.textContent = 'Device deleted successfully';
                    document.body.appendChild(successMsg);
                    
                    setTimeout(() => {
                        document.body.removeChild(successMsg);
                    }, 3000);
                } else {
                    alert('Error deleting device');
                }
            } catch (error) {
                console.error('Error deleting device:', error);
                alert('Error deleting device');
            }
        }
        
        // Refresh devices
        document.getElementById('refresh-devices').addEventListener('click', loadDevices);
        
        // Copy license key to clipboard
        function copyLicenseKey() {
            const licenseKeyInput = document.getElementById('profile-license-key');
            const licenseKey = licenseKeyInput.value;
            
            if (licenseKey === 'Not generated') {
                alert('License key not available');
                return;
            }
            
            // Copy to clipboard
            navigator.clipboard.writeText(licenseKey).then(() => {
                // Change button text temporarily
                const copyBtn = document.getElementById('copy-license-btn');
                const originalText = copyBtn.innerHTML;
                copyBtn.innerHTML = '✓ Copied!';
                copyBtn.style.background = '#27ae60';
                
                setTimeout(() => {
                    copyBtn.innerHTML = originalText;
                    copyBtn.style.background = '#2196F3';
                }, 2000);
            }).catch(err => {
                console.error('Failed to copy:', err);
                // Fallback for older browsers
                licenseKeyInput.select();
                document.execCommand('copy');
                alert('License key copied to clipboard!');
            });
        }
        
        // Profile form submission
        document.getElementById('profile-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const username = document.getElementById('profile-username').value;
            const email = document.getElementById('profile-email').value;
            
            try {
                const response = await fetch('/api/user/profile', {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                    },
                    body: JSON.stringify({ username, email })
                });
                
                if (response.ok) {
                    alert('Profile updated successfully');
                    location.reload(); // Reload to show updated info
                } else {
                    alert('Error updating profile');
                }
            } catch (error) {
                console.error('Error updating profile:', error);
                alert('Error updating profile');
            }
        });
        
        // Password form submission
        document.getElementById('password-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const currentPassword = document.getElementById('current-password').value;
            const newPassword = document.getElementById('new-password').value;
            const confirmPassword = document.getElementById('confirm-password').value;
            
            if (newPassword !== confirmPassword) {
                alert('New passwords do not match');
                return;
            }
            
            try {
                const response = await fetch('/api/user/change-password', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                    },
                    body: JSON.stringify({ 
                        current_password: currentPassword,
                        new_password: newPassword,
                        new_password_confirmation: confirmPassword
                    })
                });
                
                if (response.ok) {
                    alert('Password changed successfully');
                    document.getElementById('password-form').reset();
                } else {
                    const data = await response.json();
                    alert(data.message || 'Error changing password');
                }
            } catch (error) {
                console.error('Error changing password:', error);
                alert('Error changing password');
            }
        });
        
        // App password: set on the website, typed on the child's phone
        async function loadAppPasswordStatus() {
            try {
                const response = await fetch('/api/user/profile-data', { headers: { Accept: 'application/json' } });
                if (!response.ok) return;
                const data = await response.json();
                const status = document.getElementById('app-password-status');
                status.textContent = data.has_app_password
                    ? 'An app password is set. It is needed to set up LocaFam on a child\'s phone and to unlock a locked phone on the phone itself. Saving a new one replaces it.'
                    : 'No app password yet. Set one before you install LocaFam on a child\'s phone: the phone cannot be set up without it.';
                status.style.color = data.has_app_password ? '#6c757d' : '#c53030';
            } catch (error) {
                console.error('Could not load app password status', error);
            }
        }
        loadAppPasswordStatus();

        document.getElementById('app-password-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            const result = document.getElementById('app-password-result');
            const show = (text, ok) => { result.className = 'update-message ' + (ok ? 'success' : 'error'); result.textContent = text; };
            const appPassword = document.getElementById('app-password-new').value;

            if (appPassword !== document.getElementById('app-password-confirm').value) {
                show('The app passwords do not match', false);
                return;
            }

            try {
                const response = await fetch('/api/user/app-password', {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                    },
                    body: JSON.stringify({
                        current_password: document.getElementById('app-password-account').value,
                        app_password: appPassword,
                        app_password_confirmation: appPassword,
                    })
                });
                const data = await response.json();
                if (response.ok) {
                    show('App password saved', true);
                    e.target.reset();
                    loadAppPasswordStatus();
                } else {
                    const firstError = data.errors ? Object.values(data.errors)[0][0] : null;
                    show(firstError || data.message || 'Could not save the app password', false);
                }
            } catch (error) {
                show('Network error. Please try again.', false);
            }
        });

        // Avatar picker functionality
        const avatarPickerModal = document.getElementById('avatar-picker-modal');
        const closeAvatarPicker = document.getElementById('close-avatar-picker');
        const profileAvatar = document.getElementById('profile-avatar');
        
        // Open avatar picker
        function openAvatarPicker() {
            avatarPickerModal.style.display = 'flex';
            loadAvatarOptions();
        }
        
        // Close avatar picker
        closeAvatarPicker.addEventListener('click', () => {
            avatarPickerModal.style.display = 'none';
        });
        
        // Close modal when clicking outside
        avatarPickerModal.addEventListener('click', (e) => {
            if (e.target === avatarPickerModal) {
                avatarPickerModal.style.display = 'none';
            }
        });
        
        // Load avatar options
        function loadAvatarOptions() {
            const avatarGrid = document.getElementById('avatar-grid');
            
            // Load available icons from the same API used for devices
            fetch('/api/devices/avatar-icons')
                .then(res => res.json())
                .then(data => {
                    avatarGrid.innerHTML = '';
                    
                    if (data.icons) {
                        data.icons.forEach(icon => {
                            const avatarOption = document.createElement('div');
                            avatarOption.style.cssText = `
                                width: 64px;
                                height: 64px;
                                border-radius: 50%;
                                background: ${icon.color};
                                display: flex;
                                align-items: center;
                                justify-content: center;
                                font-size: 28px;
                                cursor: pointer;
                                transition: transform 0.2s, box-shadow 0.2s, border-color 0.2s;
                                border: 3px solid transparent;
                            `;
                            
                            avatarOption.innerHTML = icon.emoji;
                            
                            // Add hover effects
                            avatarOption.onmouseover = function() {
                                this.style.transform = 'scale(1.08)';
                                this.style.boxShadow = '0 4px 12px rgba(66, 153, 225, 0.3)';
                                this.style.borderColor = '#4299e1';
                            };
                            
                            avatarOption.onmouseout = function() {
                                this.style.transform = 'scale(1)';
                                this.style.boxShadow = 'none';
                                this.style.borderColor = 'transparent';
                            };
                            
                            // Add click handler
                            avatarOption.onclick = function() {
                                selectAvatar(icon);
                            };
                            
                            avatarGrid.appendChild(avatarOption);
                        });
                    }
                })
                .catch(err => {
                    console.error('Failed to load avatar options:', err);
                    avatarGrid.innerHTML = '<div style="text-align: center; padding: 20px; color: #6c757d; font-size: 13px;">Error loading avatar options</div>';
                });
        }
        
        // Select avatar
        function selectAvatar(icon) {
            // Update profile avatar display
            profileAvatar.style.background = icon.color;
            profileAvatar.innerHTML = `
                ${icon.emoji}
                <div style="
                    position: absolute;
                    bottom: -2px;
                    right: -2px;
                    width: 24px;
                    height: 24px;
                    background: #2196F3;
                    border-radius: 50%;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    color: white;
                    font-size: 12px;
                    border: 2px solid white;
                ">✏️</div>
            `;
            
            // Update floating menu avatar IMMEDIATELY
            const userAvatarBtn = document.getElementById('user-avatar-btn');
            userAvatarBtn.style.background = icon.color;
            userAvatarBtn.innerHTML = icon.emoji;
            
            // Force a repaint to ensure immediate visual update
            userAvatarBtn.offsetHeight;
            
            // Save to server
            saveUserAvatar(icon);
            
            // Close modal
            avatarPickerModal.style.display = 'none';
        }
        
        // Save user avatar (placeholder - you can implement the API endpoint)
        async function saveUserAvatar(icon) {
            try {
                const response = await fetch('/api/user/avatar', {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                    },
                    body: JSON.stringify({ 
                        avatar_type: 'icon',
                        avatar_value: icon.id
                    })
                });
                
                if (response.ok) {
                    // Avatar updated successfully
                } else {
                    console.error('Error updating avatar');
                }
            } catch (error) {
                console.error('Error saving avatar:', error);
            }
        }
        
        // Load user's current avatar
        async function loadUserAvatar() {
            try {
                const response = await fetch('/api/user/profile-data');
                if (response.ok) {
                    const userData = await response.json();
                    
                    if (userData.avatar_type === 'icon' && userData.avatar_value && avatarIcons[userData.avatar_value]) {
                        const iconData = avatarIcons[userData.avatar_value];
                        
                        // Update profile avatar
                        profileAvatar.style.background = iconData.color;
                        profileAvatar.innerHTML = `
                            ${iconData.emoji}
                            <div style="
                                position: absolute;
                                bottom: -2px;
                                right: -2px;
                                width: 24px;
                                height: 24px;
                                background: #2196F3;
                                border-radius: 50%;
                                display: flex;
                                align-items: center;
                                justify-content: center;
                                color: white;
                                font-size: 12px;
                                border: 2px solid white;
                            ">✏️</div>
                        `;
                        
                        // Update floating menu avatar
                        const userAvatarBtn = document.getElementById('user-avatar-btn');
                        userAvatarBtn.style.background = iconData.color;
                        userAvatarBtn.innerHTML = iconData.emoji;
                        userAvatarBtn.style.fontSize = '24px';
                    }
                }
            } catch (error) {
                console.error('Error loading user avatar:', error);
            }
        }
    </script>
    
    <!-- Include Admin Settings Modal Component -->
    @include('components.admin-settings-modal')
    
    <!-- Admin Settings JavaScript -->
    <script src="{{ asset('js/admin-settings.js') }}?v={{ filemtime(public_path('js/admin-settings.js')) }}"></script>
</body>
</html>