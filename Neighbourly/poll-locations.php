<?php
// Clean poll-locations.php - Fixed version
$userID = intval($_SESSION['user_id'] ?? 0);
$suburbID = intval($_GET['suburb'] ?? 0);

require "db-connection.php";

$pdo = new PDO("mysql:host=$host; dbname=$db; charset=utf8mb4", $user, $password, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);

if (!$userID || !$suburbID) exit;

// Get the main poll
$stmt = $pdo->prepare("
    SELECT pollID
    FROM polls
    WHERE active=1 AND suburbID=:suburb
    ORDER BY create_time DESC
    LIMIT 1
");
$stmt->execute(['suburb'=>$suburbID]);
$poll = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$poll) {
    exit;
}

$pollID = intval($poll['pollID']);

// Get location options and votes - using consistent column names
$locationOptionsStmt = $pdo->prepare("
    SELECT lo.locationOptionID, lo.address, lo.latitude, lo.longitude, lo.numVotes
    FROM poll_location_options lo
    WHERE lo.pollID = ?
    ORDER BY lo.numVotes DESC, lo.create_time ASC
");
$locationOptionsStmt->execute([$pollID]);
$locationOptions = $locationOptionsStmt->fetchAll(PDO::FETCH_ASSOC);

// Get current user's location vote
$userLocationVoteStmt = $pdo->prepare("SELECT locationOptionID FROM poll_votes WHERE pollID=? AND userID=? AND locationOptionID IS NOT NULL");
$userLocationVoteStmt->execute([$pollID, $userID]);
$currentLocationVote = $userLocationVoteStmt->fetchColumn();

$locationTotal = array_sum(array_column($locationOptions, 'numVotes'));
?>

<link rel="stylesheet" href="resources/css/poll-style.css">

<div class="poll-container">
    <div class="poll-section">
        <!-- JavaScript will convert this h4 into a collapsible header -->
        <h4>Meeting Location</h4>
        
        <!-- This content will be wrapped in poll-section-content by JavaScript -->
        <div id="add-location-section">
            <button id="add-location-btn">+ Add Location Option</button>
            
            <div id="add-location-form" class="add-option-form hidden">
                <h5>Add a location option:</h5>
                <div class="location-input-container">
                    <input type="text" id="location-input" placeholder="Start typing an address...">
                    <div id="location-suggestions" class="location-suggestions"></div>
                </div>
                <button id="submit-location" disabled>Add Location</button>
                <button id="cancel-location" type="button">Cancel</button>
            </div>
        </div>
        
        <div id="location-voting">
            <?php if (!empty($locationOptions)): ?>
                <h5>Vote for a location:</h5>
                <form id="location-vote-form">
                    <div class="location-options">
                        <?php foreach($locationOptions as $loc): ?>
                            <label>
                                <input type="radio" name="locationOption" value="<?= $loc['locationOptionID'] ?>" <?= $loc['locationOptionID'] == $currentLocationVote ? 'checked' : '' ?>>
                                <?= htmlspecialchars($loc['address']) ?>
                                <span class="vote-count">(<?= $loc['numVotes'] ?> votes)</span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <button type="submit" id="location-vote-btn">
                        <?= $currentLocationVote ? 'Update Vote' : 'Vote' ?>
                    </button>
                </form>
                
                <div class="poll-results">
                    <h6>Location Results:</h6>
                    <?php foreach($locationOptions as $loc): 
                        $pct = $locationTotal ? round(100 * $loc['numVotes'] / $locationTotal) : 0;
                    ?>
                        <div>
                            <strong><?= htmlspecialchars($loc['address']) ?></strong> 
                            (<?= $loc['numVotes'] ?> votes / <?= $pct ?>%)
                        </div>
                        <div class="opt-bar">
                            <div class="fill" style="width:<?= $pct ?>%;"></div>
                        </div>
                    <?php endforeach; ?>
                    <div><strong>Total votes: <?= $locationTotal ?></strong></div>
                </div>
            <?php else: ?>
                <p>No location options available yet. Add one above!</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="javascript/poll_logic.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const pollID = <?= $pollID ?>;
    let selectedLocation = null;
    let debounceTimer = null;

    // Elements
    const addLocationBtn = document.getElementById('add-location-btn');
    const addLocationForm = document.getElementById('add-location-form');
    const locationInput = document.getElementById('location-input');
    const locationSuggestions = document.getElementById('location-suggestions');
    const submitLocationBtn = document.getElementById('submit-location');
    const cancelLocationBtn = document.getElementById('cancel-location');
    const locationVoteForm = document.getElementById('location-vote-form');

    // Show add location form
    if (addLocationBtn) {
        addLocationBtn.addEventListener('click', function() {
            if (addLocationForm) {
                addLocationForm.classList.remove('hidden');
                if (locationInput) locationInput.focus();
            }
        });
    }

    // Cancel add location
    if (cancelLocationBtn) {
        cancelLocationBtn.addEventListener('click', function() {
            if (addLocationForm) {
                addLocationForm.classList.add('hidden');
                if (locationInput) locationInput.value = '';
                if (locationSuggestions) locationSuggestions.innerHTML = '';
                selectedLocation = null;
                if (submitLocationBtn) submitLocationBtn.disabled = true;
            }
        });
    }

    // Location input with search
    if (locationInput) {
        locationInput.addEventListener('input', function() {
            const query = this.value.trim();
            clearTimeout(debounceTimer);
            
            if (query.length < 3) {
                if (locationSuggestions) locationSuggestions.innerHTML = '';
                selectedLocation = null;
                if (submitLocationBtn) submitLocationBtn.disabled = true;
                return;
            }
            
            debounceTimer = setTimeout(() => searchAddresses(query), 300);
        });
    }

    // Search addresses
    function searchAddresses(query) {
        const encodedQuery = encodeURIComponent(query);
        const url = `https://nominatim.openstreetmap.org/search?format=json&addressdetails=1&limit=8&countrycodes=au&extratags=1&namedetails=1&q=${encodedQuery}`;
        
        fetch(url)
            .then(response => {
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                return response.json();
            })
            .then(data => {
                displaySuggestions(data);
            })
            .catch(error => {
                console.error('Error fetching locations:', error);
                if (locationSuggestions) {
                    locationSuggestions.innerHTML = '<div class="location-suggestion">Error loading suggestions</div>';
                }
            });
    }

    // Display suggestions
    function displaySuggestions(addresses) {
        if (!locationSuggestions) return;
        
        locationSuggestions.innerHTML = '';
        
        if (!addresses || addresses.length === 0) {
            locationSuggestions.innerHTML = '<div class="location-suggestion">No locations found</div>';
            return;
        }
        
        addresses.forEach(address => {
            const div = document.createElement('div');
            div.className = 'location-suggestion';
            
            let placeName = '';
            let fullAddress = '';
            
            try {
                placeName = (address.namedetails && address.namedetails.name) ? 
                    address.namedetails.name : 
                    address.display_name.split(',')[0];
                fullAddress = address.display_name;
            } catch (e) {
                placeName = address.display_name || 'Unknown location';
                fullAddress = address.display_name || '';
            }
            
            div.innerHTML = `
                <strong>${escapeHtml(placeName)}</strong><br>
                <small>${escapeHtml(fullAddress)}</small>
            `;
            div.addEventListener('click', () => selectAddress(address, placeName, fullAddress));
            locationSuggestions.appendChild(div);
        });
    }

    // Select address
    function selectAddress(address, placeName, fullAddress) {
        try {
            if (locationInput) locationInput.value = placeName;
            if (locationSuggestions) locationSuggestions.innerHTML = '';
            
            const lat = parseFloat(address.lat);
            const lon = parseFloat(address.lon);
            
            if (isNaN(lat) || isNaN(lon)) {
                throw new Error('Invalid coordinates');
            }
            
            selectedLocation = {
                address: placeName,
                full_address: fullAddress,
                latitude: lat,
                longitude: lon
            };
            if (submitLocationBtn) submitLocationBtn.disabled = false;
        } catch (error) {
            console.error('Error selecting address:', error);
            alert('Error selecting this location. Please try another.');
        }
    }

    // Submit location
    if (submitLocationBtn) {
        submitLocationBtn.addEventListener('click', function() {
            if (!selectedLocation) {
                alert('Please select a location first');
                return;
            }

            submitLocationBtn.disabled = true;
            submitLocationBtn.textContent = 'Adding...';

            fetch('poll-location-option-create.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    pollID: pollID,
                    address: selectedLocation.address,
                    latitude: selectedLocation.latitude,
                    longitude: selectedLocation.longitude
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    refreshLocationResults();
                    if (addLocationForm) addLocationForm.classList.add('hidden');
                    if (locationInput) locationInput.value = '';
                    selectedLocation = null;
                } else {
                    alert('Error adding location: ' + (data.message || 'Unknown error'));
                }
                submitLocationBtn.disabled = false;
                submitLocationBtn.textContent = 'Add Location';
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error adding location. Please try again.');
                submitLocationBtn.disabled = false;
                submitLocationBtn.textContent = 'Add Location';
            });
        });
    }

    // Handle location voting
    if (locationVoteForm) {
        locationVoteForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const locationId = formData.get('locationOption');
            
            if (!locationId) return;
            
            fetch('poll-location-vote.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `pollID=${pollID}&location_id=${locationId}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    refreshLocationResults();
                } else {
                    console.error('Vote error:', data.message);
                }
            })
            .catch(error => {
                console.error('Error voting:', error);
            });
        });
    }

    // Refresh results
    function refreshLocationResults() {
        fetch(`poll-location-data.php?pollID=${pollID}`)
            .then(response => response.json())
            .then(data => {
                if (!data.success) {
                    console.error('Failed to fetch updated data:', data.message);
                    return;
                }

                const locationOptionsContainer = document.querySelector('.location-options');
                const resultsContainer = document.querySelector('.poll-results');

                if (!locationOptionsContainer || !resultsContainer) {
                    console.error('Could not find location containers');
                    return;
                }

                // Clear old content
                locationOptionsContainer.innerHTML = '';
                resultsContainer.innerHTML = '<h6>Location Results:</h6>';

                const totalVotes = data.totalVotes;

                data.locations.forEach(loc => {
                    // Add vote option
                    const label = document.createElement('label');
                    label.style.display = 'block';
                    label.style.marginBottom = '0.5em';

                    const radio = document.createElement('input');
                    radio.type = 'radio';
                    radio.name = 'locationOption';
                    radio.value = loc.locationOptionID;
                    if (loc.locationOptionID == data.currentVote) radio.checked = true;

                    label.appendChild(radio);
                    label.appendChild(document.createTextNode(' ' + loc.address));
                    locationOptionsContainer.appendChild(label);

                    // Add result
                    const pct = totalVotes ? Math.round(100 * loc.numVotes / totalVotes) : 0;
                    resultsContainer.innerHTML += `
                        <div><strong>${escapeHtml(loc.address)}</strong> (${loc.numVotes} / ${pct}%)</div>
                        <div class="opt-bar"><div class="fill" style="width:${pct}%"></div></div>
                    `;
                });

                resultsContainer.innerHTML += `<div>Total location votes: ${totalVotes}</div>`;
            })
            .catch(error => {
                console.error('Error refreshing results:', error);
            });
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    // Hide suggestions when clicking outside
    document.addEventListener('click', function(e) {
        if (locationInput && locationSuggestions && 
            !locationInput.contains(e.target) && !locationSuggestions.contains(e.target)) {
            locationSuggestions.innerHTML = '';
        }
    });
});
</script>