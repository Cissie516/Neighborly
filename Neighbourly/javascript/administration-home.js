document.addEventListener("DOMContentLoaded", async () => {
    initializeMap();
    initializeAnalytics();
    initializeRefreshButtons();
});

function initializeMap() {
    const mapElement = document.getElementById('location-map');
    if (!mapElement) return;

    try {
        const map = L.map('location-map').setView([-25.2744, 133.7751], 4);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);

        loadCommunityLocations(map);
    } catch (error) {
        console.error('Map initialization failed:', error);
        mapElement.innerHTML = `
            <div class="map-loading">
                <span class="material-symbols-outlined">error</span>
                <p>Failed to load map</p>
            </div>
        `;
    }
}

async function loadCommunityLocations(map) {
    try {
        const response = await fetch('get-suburbs.php');
        const postcodes = await response.json();
        
        // Create a feature group to collect all markers (has getBounds method)
        const markersGroup = L.featureGroup().addTo(map);

        for (let postcode of postcodes.slice(0, 20)) { // Limit for demo
            try {
                const res = await fetch(`https://api.zippopotam.us/au/${postcode}`);
                if (!res.ok) continue;

                const data = await res.json();
                const place = data.places?.[0];

                if (place?.latitude && place?.longitude) {
                    const lat = parseFloat(place.latitude);
                    const lon = parseFloat(place.longitude);

                    // Generic marker styling
                    const marker = L.circleMarker([lat, lon], {
                        color: '#007bff',        // Blue border
                        fillColor: '#007bff',    // Blue fill
                        fillOpacity: 0.7,
                        radius: 8,
                        weight: 2
                    });

                    // Simplified popup without activity status
                    marker.bindPopup(`
                        <strong>${place.place_name}</strong><br>
                        Postcode: ${postcode}
                    `);
                    
                    // Add marker to the feature group
                    markersGroup.addLayer(marker);
                }
            } catch (e) {
                console.warn(`Failed to get location for postcode ${postcode}`);
            }
        }
        
        // Fit the map view to show all markers
        if (markersGroup.getLayers().length > 0) {
            map.fitBounds(markersGroup.getBounds(), {
                padding: [20, 20] // Add some padding around the markers
            });
        }
        
    } catch (error) {
        console.error("Error fetching suburbs:", error);
        document.getElementById('location-map').innerHTML = `
            <div class="map-loading">
                <span class="material-symbols-outlined">error</span>
                <p>Failed to load community locations</p>
            </div>
        `;
    }
}

function initializeAnalytics() {
    const chartElement = document.getElementById('user-stats-chart');
    if (!chartElement) return;

    // Simulate loading analytics data
    setTimeout(() => {
        chartElement.innerHTML = `
            <div class="chart-placeholder">
                <span class="material-symbols-outlined">analytics</span>
                <p>Chart placeholder - integrate with analytics library</p>
            </div>
        `;
    }, 2000);
}

function initializeRefreshButtons() {
    // Analytics refresh
    const refreshAnalytics = document.getElementById('refresh-analytics');
    if (refreshAnalytics) {
        refreshAnalytics.addEventListener('click', function() {
            const icon = this.querySelector('.material-symbols-outlined');
            icon.style.animation = 'spin 1s linear';
            
            setTimeout(() => {
                icon.style.animation = '';
                // Here you would reload analytics data
            }, 1000);
        });
    }

    // Map center button
    const centerMap = document.getElementById('center-map');
    if (centerMap) {
        centerMap.addEventListener('click', function() {
            // Center map on Australia
            if (window.map) {
                window.map.setView([-25.2744, 133.7751], 4);
            }
        });
    }

    // Activity refresh buttons
    const activityRefresh = document.querySelectorAll('.card-actions button');
    activityRefresh.forEach(button => {
        if (button.textContent.includes('Refresh')) {
            button.addEventListener('click', function() {
                const icon = this.querySelector('.material-symbols-outlined');
                if (icon) {
                    icon.style.animation = 'spin 1s linear';
                    setTimeout(() => {
                        icon.style.animation = '';
                    }, 1000);
                }
            });
        }
    });
}

// Store map globally for center button
window.map = null;

// Update global map reference when map is created
const originalInitializeMap = initializeMap;
initializeMap = function() {
    const mapElement = document.getElementById('location-map');
    if (!mapElement) return;

    try {
        window.map = L.map('location-map').setView([-25.2744, 133.7751], 4);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(window.map);

        loadCommunityLocations(window.map);
    } catch (error) {
        console.error('Map initialization failed:', error);
        mapElement.innerHTML = `
            <div class="map-loading">
                <span class="material-symbols-outlined">error</span>
                <p>Failed to load map</p>
            </div>
        `;
    }
};

// Add some interactive enhancements
document.addEventListener('DOMContentLoaded', function() {
    // Add click animations to action tiles
    const actionTiles = document.querySelectorAll('.action-tile:not(.disabled)');
    actionTiles.forEach(tile => {
        tile.addEventListener('click', function(e) {
            // Create ripple effect
            const ripple = document.createElement('div');
            ripple.style.cssText = `
                position: absolute;
                border-radius: 50%;
                background: rgba(0, 42, 111, 0.3);
                transform: scale(0);
                animation: ripple 0.6s linear;
                pointer-events: none;
            `;
            
            const rect = this.getBoundingClientRect();
            const size = Math.max(rect.width, rect.height);
            ripple.style.width = ripple.style.height = size + 'px';
            ripple.style.left = (e.clientX - rect.left - size / 2) + 'px';
            ripple.style.top = (e.clientY - rect.top - size / 2) + 'px';
            
            this.appendChild(ripple);
            
            setTimeout(() => {
                ripple.remove();
            }, 600);
        });
    });

    // Add CSS for ripple animation
    const style = document.createElement('style');
    style.textContent = `
        @keyframes ripple {
            to {
                transform: scale(4);
                opacity: 0;
            }
        }
    `;
    document.head.appendChild(style);
});

console.log('Administration dashboard initialized successfully');