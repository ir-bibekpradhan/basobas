// app.js - small helpers for the Basobas pages. No inline scripts are used (see the security headers).
// Leaflet (assets/vendor/leaflet) is only used to draw the maps.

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

    // ---------- Photo gallery on the room page ----------
    var mainPhoto = document.getElementById('main-photo');
    document.querySelectorAll('img[data-thumb]').forEach(function (thumb) {
        thumb.addEventListener('click', function () {
            if (mainPhoto) { mainPhoto.src = thumb.src; }
        });
    });

    // ---------- Maps (only if Leaflet was loaded on this page) ----------
    if (typeof L === 'undefined') { return; }
    L.Icon.Default.imagePath = assetsBase + 'vendor/leaflet/images/';

    var KATHMANDU = [27.7050, 85.3240];

    function newMap(elementId) {
        var map = L.map(elementId).setView(KATHMANDU, 12);
        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
        }).addTo(map);
        return map;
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
                    popup.appendChild(document.createTextNode('Rs ' + pin.rent.toLocaleString()));
                    L.marker([pin.lat, pin.lng]).addTo(resultsMap).bindPopup(popup);
                    bounds.push([pin.lat, pin.lng]);
                });
                if (bounds.length > 0) { resultsMap.fitBounds(bounds, { padding: [30, 30], maxZoom: 15 }); }
            }
            resultsMap.invalidateSize();
        });
    }

    // Add / edit room: click on the map to place the pin.
    var pickerEl = document.getElementById('picker-map');
    if (pickerEl) {
        var latInput = document.getElementById('latitude');
        var lngInput = document.getElementById('longitude');
        var picker = newMap('picker-map');
        var marker = null;

        function placePin(lat, lng) {
            if (marker === null) {
                marker = L.marker([lat, lng], { draggable: true }).addTo(picker);
                marker.on('dragend', function () {
                    var p = marker.getLatLng();
                    latInput.value = p.lat.toFixed(6);
                    lngInput.value = p.lng.toFixed(6);
                });
            } else {
                marker.setLatLng([lat, lng]);
            }
            latInput.value = lat.toFixed(6);
            lngInput.value = lng.toFixed(6);
        }

        var startLat = parseFloat(pickerEl.dataset.lat);
        var startLng = parseFloat(pickerEl.dataset.lng);
        if (!isNaN(startLat) && !isNaN(startLng)) {
            placePin(startLat, startLng);
            picker.setView([startLat, startLng], 15);
        }
        picker.on('click', function (event) { placePin(event.latlng.lat, event.latlng.lng); });

        // Choosing an area moves the map there (only if no pin was placed yet).
        var areaSelect = document.querySelector('[data-area-select]');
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
