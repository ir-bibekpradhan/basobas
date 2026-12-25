// app.js - small helpers for the Basobas pages. No inline scripts are used (see the security headers).
// Leaflet (assets/vendor/leaflet) only draws the maps. The place search asks OpenStreetMap's Nominatim service.

(function () {
    'use strict';

    // Folder where this script lives. Used to find the Leaflet marker images.
    var scriptUrl = document.currentScript ? document.currentScript.src : '';
    var assetsBase = scriptUrl.replace(/js\/app\.js.*$/, '');

    // ---------- Mobile menu ----------
    var navToggle = document.querySelector('[data-nav-toggle]');
    var nav = document.querySelector('[data-nav]');
    if (navToggle && nav) {
        navToggle.addEventListener('click', function () {
            nav.classList.toggle('open');
        });
    }

    // ---------- "Are you sure?" on forms with data-confirm ----------
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.confirm(form.getAttribute('data-confirm'))) {
                event.preventDefault();
            }
        });
    });

    // ---------- Dropdowns that apply themselves when changed (sorting and filters) ----------
    document.querySelectorAll('select[data-autosubmit-select]').forEach(function (select) {
        select.addEventListener('change', function () {
            if (select.form) { select.form.submit(); }
        });
    });

    // ---------- The eSewa page sends the form on its own ----------
    var autoForm = document.querySelector('form[data-autosubmit]');
    if (autoForm) {
        setTimeout(function () { autoForm.submit(); }, 1200);
    }

    // ---------- Range sliders show their number ----------
    document.querySelectorAll('input[data-range]').forEach(function (slider) {
        var output = document.querySelector('output[data-output-for="' + slider.id + '"]');
        slider.addEventListener('input', function () {
            if (output) { output.textContent = slider.value; }
        });
    });

    // ---------- Register form: the ID upload is only for landlords ----------
    var landlordBlock = document.querySelector('[data-landlord-only]');
    document.querySelectorAll('input[data-role-choice]').forEach(function (radio) {
        radio.addEventListener('change', function () {
            if (landlordBlock) { landlordBlock.hidden = radio.value !== 'landlord'; }
        });
    });

    // ---------- Visit date and move-in date: the move-in can never be before the visit ----------
    document.querySelectorAll('input[data-visit-date]').forEach(function (visit) {
        var moveIn = visit.form ? visit.form.querySelector('input[data-move-in]') : null;
        if (!moveIn) { return; }
        function sync() {
            if (!visit.value) { return; }
            moveIn.min = visit.value;
            if (moveIn.value && moveIn.value < visit.value) { moveIn.value = visit.value; }
        }
        visit.addEventListener('change', sync);
        sync();
    });

    // ---------- Photo gallery on the room page ----------
    var mainPhoto = document.getElementById('main-photo');
    document.querySelectorAll('img[data-thumb]').forEach(function (thumb) {
        thumb.addEventListener('click', function () {
            if (mainPhoto) { mainPhoto.src = thumb.src; }
        });
    });

    // ---------- "Use my location" on the search page ----------
    var locateButton = document.querySelector('[data-use-location]');
    if (locateButton) {
        locateButton.addEventListener('click', function () {
            var form = locateButton.form;
            var errorText = document.querySelector('[data-location-error]');
            if (!navigator.geolocation) { if (errorText) { errorText.hidden = false; } return; }
            locateButton.disabled = true;
            navigator.geolocation.getCurrentPosition(function (position) {
                document.getElementById('loc_lat').value = position.coords.latitude.toFixed(6);
                document.getElementById('loc_lng').value = position.coords.longitude.toFixed(6);
                var landmark = form.querySelector('[data-landmark-select]');
                if (landmark) { landmark.value = ''; }
                var sort = form.querySelector('select[name="sort"]');
                if (sort) { sort.value = 'nearest'; }
                form.submit();
            }, function () {
                locateButton.disabled = false;
                if (errorText) { errorText.hidden = false; }
            }, { timeout: 10000 });
        });
    }
    // Choosing a place from the list replaces the saved location.
    var landmarkSelect = document.querySelector('[data-landmark-select]');
    if (landmarkSelect) {
        landmarkSelect.addEventListener('change', function () {
            var lat = document.getElementById('loc_lat');
            var lng = document.getElementById('loc_lng');
            if (landmarkSelect.value !== '' && lat && lng) { lat.value = ''; lng.value = ''; }
        });
    }

    // ---------- Maps (only if Leaflet was loaded on this page) ----------
    if (typeof L === 'undefined') { return; }
    L.Icon.Default.imagePath = assetsBase + 'vendor/leaflet/images/';

    var KATHMANDU = [27.7050, 85.3240];
    var SEARCH_AREA = '85.15,27.85,85.60,27.55';      // left, top, right, bottom of Kathmandu valley

    function newMap(elementId) {
        var map = L.map(elementId).setView(KATHMANDU, 12);
        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
        }).addTo(map);
        return map;
    }

    // Distance in km between two points (Haversine, the same formula as in includes/recommender.php).
    function distanceKm(lat1, lon1, lat2, lon2) {
        var rad = Math.PI / 180;
        var a = Math.pow(Math.sin((lat2 - lat1) * rad / 2), 2)
              + Math.cos(lat1 * rad) * Math.cos(lat2 * rad) * Math.pow(Math.sin((lon2 - lon1) * rad / 2), 2);
        return 2 * 6371 * Math.asin(Math.min(1, Math.sqrt(a)));
    }

    // Search a place name inside Kathmandu valley. Calls done(list) with [{name, lat, lng}].
    function searchPlace(text, done) {
        var url = 'https://nominatim.openstreetmap.org/search?format=jsonv2&limit=6&countrycodes=np&bounded=1&viewbox='
                + SEARCH_AREA + '&q=' + encodeURIComponent(text);
        fetch(url, { headers: { 'Accept': 'application/json' } })
            .then(function (response) { return response.json(); })
            .then(function (rows) {
                done(rows.map(function (row) {
                    return { name: row.display_name, lat: parseFloat(row.lat), lng: parseFloat(row.lon) };
                }));
            })
            .catch(function () { done(null); });
    }

    // A search box that shows a result list. onPick(result) runs when one is chosen.
    function wireSearch(input, button, list, onPick) {
        function run() {
            var text = input.value.trim();
            if (text.length < 3) { return; }
            list.hidden = false;
            list.innerHTML = '<li class="muted">Searching...</li>';
            searchPlace(text, function (results) {
                list.innerHTML = '';
                if (results === null) { list.innerHTML = '<li class="muted">The search is not available now (check your internet). You can still click on the map.</li>'; return; }
                if (results.length === 0) { list.innerHTML = '<li class="muted">Nothing found in Kathmandu valley. Try another name.</li>'; return; }
                results.forEach(function (result) {
                    var item = document.createElement('li');
                    var pick = document.createElement('button');
                    pick.type = 'button';
                    pick.textContent = result.name;
                    pick.addEventListener('click', function () { list.hidden = true; onPick(result); });
                    item.appendChild(pick);
                    list.appendChild(item);
                });
            });
        }
        button.addEventListener('click', run);
        input.addEventListener('keydown', function (event) {
            if (event.key === 'Enter') { event.preventDefault(); run(); }
        });
    }

    // One room: a single pin.
    var roomMapEl = document.getElementById('room-map');
    if (roomMapEl) {
        var roomPoint = [parseFloat(roomMapEl.dataset.lat), parseFloat(roomMapEl.dataset.lng)];
        var roomMap = newMap('room-map');
        roomMap.setView(roomPoint, 15);
        // The title comes from the landlord, so it is added as plain text (never as HTML).
        var roomPopup = document.createElement('div');
        roomPopup.textContent = roomMapEl.dataset.title;
        L.marker(roomPoint).addTo(roomMap).bindPopup(roomPopup);
    }

    // Search results: many pins. The map is built when the panel is opened, because a hidden map has no size.
    var panel = document.querySelector('[data-map-panel]');
    var resultsEl = document.getElementById('results-map');
    if (panel && resultsEl) {
        var resultsMap = null;
        panel.addEventListener('toggle', function () {
            if (!panel.open) { return; }
            if (resultsMap === null) {
                resultsMap = newMap('results-map');
                var pins = JSON.parse(resultsEl.dataset.pins);
                var bounds = [];
                pins.forEach(function (pin) {
                    var popup = document.createElement('div');
                    var link = document.createElement('a');
                    link.href = resultsEl.dataset.base + pin.id;
                    link.textContent = pin.title;
                    popup.appendChild(link);
                    popup.appendChild(document.createElement('br'));
                    popup.appendChild(document.createTextNode('Rs ' + pin.rent.toLocaleString() + ' per month'));
                    L.marker([pin.lat, pin.lng]).addTo(resultsMap).bindPopup(popup);
                    bounds.push([pin.lat, pin.lng]);
                });
                if (bounds.length > 0) { resultsMap.fitBounds(bounds, { padding: [30, 30], maxZoom: 15 }); }
                // The search box moves the map to the place that was typed.
                var rInput = document.getElementById('results-map-search');
                var rButton = document.getElementById('results-map-search-btn');
                var rList = document.getElementById('results-map-list');
                if (rInput && rButton && rList) {
                    wireSearch(rInput, rButton, rList, function (result) { resultsMap.setView([result.lat, result.lng], 15); });
                }
            }
            resultsMap.invalidateSize();
        });
    }

    // Add / edit room: search or click to place the pin. No latitude or longitude is typed by hand.
    var pickerEl = document.getElementById('picker-map');
    if (pickerEl) {
        var latInput = document.getElementById('latitude');
        var lngInput = document.getElementById('longitude');
        var areaSelect = document.querySelector('[data-area-select]');
        var addressInput = document.getElementById('address');
        var areaHint = document.querySelector('[data-area-hint]');
        var pinStatus = document.getElementById('pin-status');
        var picker = newMap('picker-map');
        var marker = null;

        // Choose the area that is closest to the pin, unless the chosen area already fits (within 5 km).
        function matchArea(lat, lng) {
            if (!areaSelect) { return; }
            var best = null, bestDistance = Infinity, currentDistance = Infinity;
            Array.prototype.forEach.call(areaSelect.options, function (option) {
                if (!option.dataset.lat) { return; }
                var d = distanceKm(lat, lng, parseFloat(option.dataset.lat), parseFloat(option.dataset.lng));
                if (d < bestDistance) { bestDistance = d; best = option; }
                if (option.selected) { currentDistance = d; }
            });
            if (best && currentDistance > 5) {
                areaSelect.value = best.value;
                if (areaHint) { areaHint.textContent = 'Area set to ' + best.textContent + ' because the pin is closest to it. You can change it.'; }
            }
        }

        function placePin(lat, lng) {
            if (marker === null) {
                marker = L.marker([lat, lng], { draggable: true }).addTo(picker);
                marker.on('dragend', function () {
                    var p = marker.getLatLng();
                    placePin(p.lat, p.lng);
                });
            } else {
                marker.setLatLng([lat, lng]);
            }
            latInput.value = lat.toFixed(6);
            lngInput.value = lng.toFixed(6);
            if (pinStatus) { pinStatus.textContent = 'Pin placed. You can drag it to fix the position.'; }
            matchArea(lat, lng);
        }

        var startLat = parseFloat(pickerEl.dataset.lat);
        var startLng = parseFloat(pickerEl.dataset.lng);
        if (!isNaN(startLat) && !isNaN(startLng)) {
            placePin(startLat, startLng);
            picker.setView([startLat, startLng], 15);
        }
        picker.on('click', function (event) { placePin(event.latlng.lat, event.latlng.lng); });

        // The search box above the map.
        wireSearch(document.getElementById('map-search'), document.getElementById('map-search-btn'),
            document.getElementById('map-results'), function (result) {
                picker.setView([result.lat, result.lng], 17);
                placePin(result.lat, result.lng);
                // Use the first words of the place name as the address, if the landlord has not typed one.
                if (addressInput && addressInput.value.trim() === '') {
                    addressInput.value = result.name.split(',').slice(0, 3).join(',').trim();
                }
            });

        // Choosing an area moves the map there (only if no pin was placed yet).
        if (areaSelect) {
            areaSelect.addEventListener('change', function () {
                var option = areaSelect.options[areaSelect.selectedIndex];
                if (option && option.dataset.lat && marker === null) {
                    picker.setView([parseFloat(option.dataset.lat), parseFloat(option.dataset.lng)], 14);
                }
            });
        }
    }
})();
