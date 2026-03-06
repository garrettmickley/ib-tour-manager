jQuery(document).ready(function($) {
    'use strict';
    
    console.log('IB Tour Manager Admin JS loaded');
    
    // Modal elements
    var $stopModal = $('#stop-modal');
    var $tourModal = $('#tour-modal');
    var $addStopBtn = $('#add-stop-btn');
    var $addTourBtn = $('#add-tour-btn');
    var $closeModal = $('.close-modal, .cancel-modal');
    var $stopForm = $('#stop-form');
    var $tourForm = $('#tour-form');
    var $saveStopBtn = $('#save-stop-btn');
    var $saveTourBtn = $('#save-tour-btn');
    var $tourSelect = $('#tour-select');
    
    // Initialize form fields on page load (in case modal is pre-rendered)
    if ($('#stop_type').length) {
        var initialStopType = $('#stop_type').val() || 'venue';
        updateFormFields(initialStopType);
    }
    
    console.log('Modal elements:', {
        stopModal: $stopModal.length,
        tourModal: $tourModal.length,
        addStopBtn: $addStopBtn.length,
        addTourBtn: $addTourBtn.length,
        tourSelect: $tourSelect.length
    });
    
    // Initialize form fields on page load (in case modal is pre-rendered)
    if ($('#stop_type').length) {
        var initialStopType = $('#stop_type').val() || 'venue';
        updateFormFields(initialStopType);
    }
    
    // Ensure tour is selected on page load if tour_id is in URL
    var urlParams = new URLSearchParams(window.location.search);
    var tourIdFromUrl = urlParams.get('tour_id');
    if (tourIdFromUrl && $tourSelect.length) {
        $tourSelect.val(tourIdFromUrl);
    }
    
    function collectStopOrders() {
        var orders = [];
        $('#tour-stops-list .tour-stop-item').each(function(index) {
            var stopId = $(this).data('id');
            if (stopId) {
                orders.push({
                    id: stopId,
                    order: index
                });
            }
        });
        return orders;
    }

    function saveStopOrders(reloadOnSuccess) {
        var orders = collectStopOrders();
        if (orders.length === 0) {
            return;
        }

        $.ajax({
            url: iblTourManagerAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'ibl_tour_manager_reorder_stops',
                orders: orders,
                nonce: iblTourManagerAdmin.nonce
            },
            success: function(response) {
                if (response.success) {
                    console.log('Stops reordered successfully');
                    if (reloadOnSuccess) {
                        setTimeout(function() {
                            location.reload();
                        }, 300);
                    }
                } else {
                    console.error('Failed to reorder stops:', response);
                    alert('Failed to save new order. Please try again.');
                }
            },
            error: function(xhr, status, error) {
                console.error('Reorder stops error:', error);
                alert('Error saving new order. Please try again.');
            }
        });
    }

    // Initialize drag-and-drop reordering for stops
    if ($('#tour-stops-list').length && typeof $.fn.sortable !== 'undefined') {
        $('#tour-stops-list').sortable({
            items: '.tour-stop-item',
            handle: '.stop-header, .tour-stop-item',
            axis: 'y',
            cursor: 'move',
            opacity: 0.6,
            update: function(event, ui) {
                saveStopOrders(true);
            }
        });
    }

    // Touch/mobile fallback: explicit move buttons for reordering.
    $(document).on('click', '.move-stop-up, .move-stop-down', function(e) {
        e.preventDefault();
        var $item = $(this).closest('.tour-stop-item');
        if ($item.length === 0) {
            return;
        }

        if ($(this).hasClass('move-stop-up')) {
            var $prev = $item.prev('.tour-stop-item');
            if ($prev.length) {
                $item.insertBefore($prev);
            } else {
                return;
            }
        } else {
            var $next = $item.next('.tour-stop-item');
            if ($next.length) {
                $item.insertAfter($next);
            } else {
                return;
            }
        }

        saveStopOrders(true);
    });

    // Keep single tour (downgrade flow: archive others, keep one active)
    $('#ibl-tour-manager-keep-single-tour-form').on('submit', function(e) {
        e.preventDefault();
        var $form = $(this);
        var $msg = $('#ibl-keep-single-tour-message');
        var $btn = $form.find('button[type="submit"]');
        var tourId = $form.find('#ibl-keep-tour-id').val();
        if (!tourId) return;
        if (typeof iblTourManagerAdmin === 'undefined') {
            $msg.text('Page configuration error. Please refresh the page.').addClass('error');
            return;
        }
        $msg.text('').removeClass('error');
        $msg.text('Saving…').removeClass('error');
        $btn.prop('disabled', true);
        $.ajax({
            url: iblTourManagerAdmin.ajaxUrl,
            type: 'POST',
            dataType: 'json',
            data: {
                action: 'ibl_tour_manager_keep_single_tour',
                nonce: iblTourManagerAdmin.nonce,
                tour_id: tourId
            },
            success: function(response) {
                try {
                    if (response && response.success) {
                        window.location.reload();
                        return;
                    }
                    if (response && response.data && response.data.message) {
                        $msg.text(response.data.message).addClass('error');
                    } else {
                        $msg.text('Something went wrong. Please refresh and try again.').addClass('error');
                    }
                } catch (err) {
                    window.location.reload();
                }
                $btn.prop('disabled', false);
            },
            error: function(xhr, status, err) {
                $btn.prop('disabled', false);
                var msg = 'Request failed. Please refresh the page and try again.';
                if (xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) {
                    msg = xhr.responseJSON.data.message;
                } else if (xhr.responseText && xhr.responseText.length < 200) {
                    msg = xhr.responseText;
                }
                $msg.text(msg).addClass('error');
            }
        });
    });
    
    // Address autocomplete
    var autocomplete;
    
    // Initialize Google Places Autocomplete if available
    if (typeof google !== 'undefined' && google.maps && google.maps.places) {
        var addressInput = document.getElementById('address');
        if (addressInput) {
            autocomplete = new google.maps.places.Autocomplete(addressInput, {
                componentRestrictions: { country: 'us' },
                fields: ['address_components', 'geometry', 'formatted_address']
            });
            
            autocomplete.addListener('place_changed', function() {
                var place = autocomplete.getPlace();
                if (!place.geometry) {
                    return;
                }
                
                // Extract address components
                var addressComponents = place.address_components;
                var streetNumber = '';
                var route = '';
                var city = '';
                var state = '';
                var zip = '';
                
                for (var i = 0; i < addressComponents.length; i++) {
                    var component = addressComponents[i];
                    var types = component.types;
                    
                    if (types.indexOf('street_number') !== -1) {
                        streetNumber = component.long_name;
                    }
                    if (types.indexOf('route') !== -1) {
                        route = component.long_name;
                    }
                    if (types.indexOf('locality') !== -1) {
                        city = component.long_name;
                    }
                    if (types.indexOf('administrative_area_level_1') !== -1) {
                        state = component.short_name;
                    }
                    if (types.indexOf('postal_code') !== -1) {
                        zip = component.long_name;
                    }
                }
                
                // Fill in form fields
                $('#address').val((streetNumber + ' ' + route).trim());
                $('#city').val(city);
                $('#state').val(state);
                $('#zip').val(zip);
                $('#full_address').val(place.formatted_address);
                $('#latitude').val(place.geometry.location.lat());
                $('#longitude').val(place.geometry.location.lng());
            });
        }
    }
    
    // Tour management
    $addTourBtn.on('click', function() {
        resetTourForm();
        $('#tour-modal-title').text('Add Tour');
        $('#tour-id').val('0');
        $tourModal.show();
        window.scrollTo(0, 0);
    });
    
    function resetTourForm() {
        $tourForm[0].reset();
        $('#tour-id').val('0');
        $('#tour_name').val('');
        $('#tour_description').val('');
        $('#tour-modal-title').text('Add Tour');
        clearTourSetlistData();
    }
    
    $(document).on('click', '.edit-tour', function() {
        var tourId = $(this).data('id');
        loadTourData(tourId);
    });
    
    $(document).on('click', '.delete-tour', function() {
        if (!confirm('Are you sure you want to delete this tour? All stops will also be deleted.')) {
            return;
        }
        var tourId = $(this).data('id');
        deleteTour(tourId);
    });

    $(document).on('click', '.restore-tour', function() {
        var tourId = $(this).data('id');
        if (!tourId) return;
        unarchiveTour(tourId);
    });
    
    $saveTourBtn.on('click', function() {
        saveTour();
    });
    
    // Load from setlist library into tour default
    $('#tour-apply-setlist-library-btn').on('click', function() {
        var setId = $('#tour-load-setlist-library').val();
        if (!setId || setId === '') {
            return;
        }
        $.ajax({
            url: iblTourManagerAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'ibl_tour_manager_get_standalone_setlist',
                id: setId,
                nonce: iblTourManagerAdmin.nonce
            },
            dataType: 'json',
            success: function(response) {
                if (!response.success || !response.data || !response.data.data) {
                    alert('Could not load setlist.');
                    return;
                }
                var setlist = response.data.data;
                $('#tour_setlist_name').val(setlist.name || '');
                $('#tour_setlist_notes').val(setlist.notes || '');
                $('#tour_setlist_full_audio_id').val(setlist.full_setlist_audio_id || '');
                $('#tour-setlist-audio-preview').empty();
                $('#tour-setlist-audio-upload-btn').text(setlist.full_setlist_audio_id ? 'Change Audio File' : 'Select Audio File');
                $('#tour-setlist-audio-remove-btn').toggle(!!setlist.full_setlist_audio_id);
                if (setlist.full_setlist_audio_id) {
                    loadAudioPreview(setlist.full_setlist_audio_id, '#tour-setlist-audio-preview', '#tour-setlist-audio-upload-btn', '#tour-setlist-audio-remove-btn');
                }
                $('#tour-setlist-songs-list').empty();
                if (setlist.songs && setlist.songs.length > 0) {
                    setlist.songs.forEach(function(song) {
                        var clonedSong = Object.assign({}, song);
                        addSongRow(clonedSong, '#tour-setlist-songs-list', 'tour-');
                    });
                    initSongSortable('#tour-setlist-songs-list');
                }
            },
            error: function() {
                alert('Error loading setlist.');
            }
        });
    });
    
    // Tour selector change
    if ($tourSelect.length) {
        console.log('Tour selector found, attaching change handler');
        $tourSelect.on('change', function() {
            var tourId = $(this).val();
            console.log('Tour changed to:', tourId);
            if (tourId) {
                window.location.href = '?page=indie-backline-tour-manager&tour_id=' + tourId;
            }
        });
    } else {
        console.warn('Tour selector not found');
    }
    
    // Open modal for adding new stop
    $addStopBtn.on('click', function() {
        resetStopForm();
        $('#modal-title').text('Add Stop');
        $('#stop-id').val('0');
        $('#stop_type').val('venue'); // Default to venue
        $('#is_tba').prop('checked', false);
        $('#show_in_band_view').prop('checked', true);
        $('#show_in_fan_view').prop('checked', true); // Venue default: show in Fan View
        $stopModal.show();
        window.scrollTo(0, 0);
        setTimeout(function() {
            updateFormFields('venue');
            updateTbaRequired();
            // New venue stop: use tour default setlist
            $('#use-tour-default-setlist').prop('checked', true);
            clearSetlistData();
            $('#setlist-id').val('0');
            $('#setlist-stop-id').val('0');
            var tourId = $('#tour_id').val();
            if (tourId) {
                loadTourSetlistForStop(tourId);
            }
            var $first = $stopModal.find('input:visible, select:visible, textarea:visible').first();
            if ($first.length) {
                $first.focus();
            }
        }, 100);
    });
    
    // Close modals
    $closeModal.on('click', function() {
        $stopModal.hide();
        $tourModal.hide();
    });
    
    // Click outside modal to close
    $(window).on('click', function(event) {
        if ($(event.target).is($stopModal)) {
            $stopModal.hide();
        }
        if ($(event.target).is($tourModal)) {
            $tourModal.hide();
        }
    });
    
    // Edit stop
    $(document).on('click', '.edit-stop', function(e) {
        e.preventDefault();
        var stopId = $(this).data('id');
        console.log('Edit stop clicked, stopId:', stopId);
        if (stopId) {
            loadStopData(stopId);
        } else {
            console.error('No stop ID found');
        }
    });
    
    // Delete stop
    $(document).on('click', '.delete-stop', function() {
        if (!confirm('Are you sure you want to delete this stop?')) {
            return;
        }
        
        var stopId = $(this).data('id');
        deleteStop(stopId);
    });
    
    // Unified search button - use event delegation since button is in modal
    $(document).on('click', '#search-btn', function(e) {
        e.preventDefault();
        var query = $('#venue_name').val();
        if (!query) {
            alert('Please enter a location name or address to search');
            return;
        }
        // Use venue search for all types (it works for addresses too)
        searchVenue(query);
    });
    
    // Handle stop type change to show/hide fields
    $(document).on('change', '#stop_type', function() {
        var stopType = $(this).val();
        updateFormFields(stopType);
        // When adding new stop, default Fan View to checked for venues only
        if ($('#stop-id').val() === '0' || $('#stop-id').val() === '') {
            $('#show_in_fan_view').prop('checked', stopType === 'venue');
        }
    });
    
    function updateFormFields(stopType) {
        console.log('updateFormFields called with stopType:', stopType);
        // Hide all conditional fields first (setlist only for venues)
        $('.venue-times').hide();
        $('.stop-times').hide();
        $('.ending-point-times').hide();
        $('.setlist-section').hide();
        
        // Remove required attributes
        $('#load_in_time, #sound_check_time, #doors_open_time, #play_time, #time_spent').removeAttr('required');
        
        if (stopType === 'venue') {
            // Show venue time fields (all optional)
            $('.venue-times').css('display', '');
            $('.setlist-section').css('display', 'table-row'); // table-row for <tr> elements
            console.log('Showing venue fields and setlist section. Setlist section elements found:', $('.setlist-section').length);
        } else if (stopType === 'stop') {
            // Show time spent field (required only when not TBA)
            $('.stop-times').css('display', '');
        } else if (stopType === 'ending_point') {
            $('.ending-point-times').css('display', '');
        }
        // Launching point: no additional fields needed
        updateTbaRequired();
    }
    
    function updateTbaRequired() {
        var isTba = $('#is_tba').is(':checked');
        var stopType = $('#stop_type').val();
        if (isTba) {
            $('#venue_name, #address, #city, #state, #time_spent').removeAttr('required');
        } else {
            $('#venue_name, #address, #city, #state').attr('required', 'required');
            if (stopType === 'stop') {
                $('#time_spent').attr('required', 'required');
            } else {
                $('#time_spent').removeAttr('required');
            }
        }
    }
    
    $(document).on('change', '#is_tba', function() {
        updateTbaRequired();
    });
    
    // Save stop
    $saveStopBtn.on('click', function() {
        if (!$stopForm[0].checkValidity()) {
            $stopForm[0].reportValidity();
            return;
        }
        
        // Validate date is set
        var stopDate = $('#stop_date').val();
        if (!stopDate) {
            alert('Please select a date for this stop');
            $('#stop_date').focus();
            return;
        }
        
        // Build full address if not set
        if (!$('#full_address').val()) {
            var fullAddr = $('#address').val() + ', ' + 
                          $('#city').val() + ', ' + 
                          $('#state').val() + ' ' + 
                          $('#zip').val();
            $('#full_address').val(fullAddr.trim());
        }
        
        // Geocode address if lat/lng not set
        if (!$('#latitude').val() || !$('#longitude').val()) {
            geocodeAddress(function() {
                saveStopData();
            });
        } else {
            saveStopData();
        }
    });
    
    // Load stop data for editing
    function loadStopData(stopId) {
        console.log('loadStopData called with stopId:', stopId);
        if (!stopId) {
            console.error('loadStopData: No stop ID provided');
            return;
        }
        
        if (typeof iblTourManagerAdmin === 'undefined') {
            console.error('loadStopData: iblTourManagerAdmin is not defined');
            return;
        }
        
        $.ajax({
            url: iblTourManagerAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'ibl_tour_manager_get_stop',
                id: stopId,
                nonce: iblTourManagerAdmin.nonce
            },
            success: function(response) {
                console.log('Get stop response:', response);
                if (response.success && response.data) {
                    // Handle nested data structure: response.data.data or response.data
                    var stop = response.data.data || response.data;
                    console.log('Loading stop data for edit - Actual stop object:', stop);
                    console.log('Stop object keys:', Object.keys(stop));
                    console.log('Stop ID value (direct):', stop.id);
                    console.log('Stop ID value (bracket):', stop['id']);
                    
                    // Set ID FIRST - this is critical for edit vs create (before clearing anything)
                    var stopId = stop.id || stop['id'] || '0';
                    
                    if (stopId === '0' || stopId === 0) {
                        console.error('WARNING: Stop ID is 0! This will create a new stop instead of editing!');
                        console.log('Full stop object (stringified):', JSON.stringify(stop, null, 2));
                    }
                    $('#stop-id').val(stopId);
                    console.log('Set stop-id to:', $('#stop-id').val(), 'from stop.id:', stop.id, 'stopId variable:', stopId);
                    
                    // Use the actual stop object (no need for stopData since we've already unwrapped it)
                    var stopData = stop;
                    
                    // Determine stop type BEFORE clearing fields
                    var stopType = stop.stop_type || (stop.is_launching_point == 1 ? 'launching_point' : 'venue');
                    
                    // Set stop type FIRST so updateFormFields shows the right fields
                    $('#stop_type').val(stopType);
                    updateFormFields(stopType);
                    
                    // NOW clear only the data fields (not ID, not stop_type)
                    $('#venue_name, #address, #city, #state, #zip, #full_address, #stop_date, #doors_open_time, #sound_check_time, #load_in_time, #play_time, #time_spent, #arrive_by_time, #buy_tickets_url, #flyer_image_id, #latitude, #longitude').val('');
                    $('#is_tba').prop('checked', false);

                    // Set display checkboxes from saved stop data (only 1 or '1' = checked; missing = defaults)
                    var isTba = stop.is_tba !== undefined && stop.is_tba !== null && (stop.is_tba === 1 || stop.is_tba === '1');
                    var showBand = stop.show_in_band_view !== undefined && stop.show_in_band_view !== null
                        ? (stop.show_in_band_view === 1 || stop.show_in_band_view === '1')
                        : true;
                    var showFan = stop.show_in_fan_view !== undefined && stop.show_in_fan_view !== null
                        ? (stop.show_in_fan_view === 1 || stop.show_in_fan_view === '1')
                        : (stopType === 'venue');
                    $('#is_tba').prop('checked', isTba);
                    $('#show_in_band_view').prop('checked', showBand);
                    $('#show_in_fan_view').prop('checked', showFan);

                    // Now populate all fields
                    $('#venue_name').val(stop.venue_name || '');
                    $('#address').val(stop.address || '');
                    $('#city').val(stop.city || '');
                    $('#state').val(stop.state || '');
                    $('#zip').val(stop.zip || '');
                    $('#full_address').val(stop.full_address || '');
                    
                    // Set time_spent for stops
                    if (stopType === 'stop' && stop.time_spent) {
                        $('#time_spent').val(stop.time_spent);
                    }
                    
                    // Set buy_tickets_url for venues
                    if (stopType === 'venue' && stop.buy_tickets_url) {
                        $('#buy_tickets_url').val(stop.buy_tickets_url);
                    }
                    // Set flyer for venues
                    if (stopType === 'venue' && stop.flyer_image_id) {
                        $('#flyer_image_id').val(stop.flyer_image_id);
                        $('#flyer-image-upload-btn').text('Change Flyer Image');
                        $('#flyer-image-remove-btn').show();
                        loadFlyerPreview(stop.flyer_image_id);
                    } else {
                        $('#flyer_image_id').val('');
                        $('#flyer-image-upload-btn').text('Select Flyer Image');
                        $('#flyer-image-remove-btn').hide();
                        $('#flyer-image-preview').empty();
                    }
                    
                    // Split datetime into date and time
                    var isValidDatetime = function(s) { return s && String(s).indexOf('0000-00-00') === -1; };
                    var validDateOnly = function(s) { return s && /^\d{4}-\d{2}-\d{2}$/.test(String(s).trim()); };
                    // Date: prefer stop_date (date-only column) so we don't show invented times
                    if (validDateOnly(stop.stop_date)) {
                        $('#stop_date').val(stop.stop_date.trim());
                    } else if (stopType === 'venue') {
                        if (isValidDatetime(stop.load_in_time)) {
                            var stopDate = formatDateInput(new Date(stop.load_in_time));
                            if (stopDate) $('#stop_date').val(stopDate);
                        } else if (isValidDatetime(stop.play_time)) {
                            var stopDate = formatDateInput(new Date(stop.play_time));
                            if (stopDate) $('#stop_date').val(stopDate);
                        }
                    } else if (isValidDatetime(stop.load_in_time)) {
                        var stopDate = formatDateInput(new Date(stop.load_in_time));
                        if (stopDate) $('#stop_date').val(stopDate);
                    } else if (isValidDatetime(stop.play_time)) {
                        var stopDate = formatDateInput(new Date(stop.play_time));
                        if (stopDate) $('#stop_date').val(stopDate);
                    }
                    if (stopType === 'venue') {
                        var stopDateVal = $('#stop_date').val() || '';
                        var isOldPlaceholder = function(dt) {
                            return stopDateVal && dt && String(dt) === stopDateVal + ' 12:00:00';
                        };
                        if (isValidDatetime(stop.doors_open_time)) {
                            $('#doors_open_time').val(formatTimeInput(new Date(stop.doors_open_time)));
                        }
                        if (isValidDatetime(stop.sound_check_time)) {
                            $('#sound_check_time').val(formatTimeInput(new Date(stop.sound_check_time)));
                        }
                        if (isValidDatetime(stop.load_in_time) && !isOldPlaceholder(stop.load_in_time)) {
                            $('#load_in_time').val(formatTimeInput(new Date(stop.load_in_time)));
                        }
                        if (isValidDatetime(stop.play_time) && !isOldPlaceholder(stop.play_time)) {
                            $('#play_time').val(formatTimeInput(new Date(stop.play_time)));
                        }
                    }
                    
                    $('#latitude').val(stop.latitude || '');
                    $('#longitude').val(stop.longitude || '');
                    
                    // Ending point: arrive-by time is stored in load_in_time
                    if (stopType === 'ending_point' && isValidDatetime(stop.load_in_time)) {
                        var arriveBy = new Date(stop.load_in_time);
                        var midnight = /^\d{4}-\d{2}-\d{2}\s+00:00:00$/.test(String(stop.load_in_time).trim());
                        if (!midnight) {
                            $('#arrive_by_time').val(formatTimeInput(arriveBy));
                        } else {
                            $('#arrive_by_time').val('');
                        }
                    } else {
                        $('#arrive_by_time').val('');
                    }
                    
                    // Load setlist data if venue
                    if (stopType === 'venue') {
                        // Get tour_id for loading tour setlist preview
                        var tourId = $('#tour_id').val();
                        loadSetlistData(stopId, tourId);
                    } else {
                        clearSetlistData();
                    }
                    
                    // Clear any search results
                    $('#venue-search-results').hide().html('');
                    
                    $('#modal-title').text('Edit Stop');
                    // Show modal first, then ensure fields are visible
                    $stopModal.show();
                    window.scrollTo(0, 0);

                    // Update visibility/required; do NOT trigger stop_type change (would overwrite display checkboxes for new-stop logic)
                    setTimeout(function() {
                        updateFormFields(stopType);
                        updateTbaRequired();
                    }, 100);
                } else {
                    console.error('Get stop failed:', response);
                    alert('Failed to load stop data: ' + (response.data && response.data.message ? response.data.message : 'Unknown error'));
                }
            },
            error: function(xhr, status, error) {
                console.error('Get stop AJAX error:', {xhr: xhr, status: status, error: error});
                alert('Error loading stop data. Please check the console for details.');
            }
        });
    }
    
    function saveStopData() {
        var stopDate = $('#stop_date').val();
        var stopType = $('#stop_type').val();
        var doorsOpenTime = $('#doors_open_time').val();
        var soundCheckTime = $('#sound_check_time').val();
        var loadInTime = $('#load_in_time').val();
        var playTime = $('#play_time').val();
        var timeSpent = $('#time_spent').val();
        var arriveByTime = $('#arrive_by_time').val();
        var stopId = $('#stop-id').val();
        console.log('Saving stop - ID from form:', stopId, 'Type:', typeof stopId, 'Element exists:', $('#stop-id').length > 0);

        // Read display checkboxes from the stop form only (avoid any duplicate/global state)
        var $form = $('#stop-form');
        var isTba = $form.find('#is_tba').is(':checked');
        var showBand = $form.find('#show_in_band_view').is(':checked');
        var showFan = $form.find('#show_in_fan_view').is(':checked');
        console.log('IBL save: is_tba=', isTba, 'show_in_band_view=', showBand, 'show_in_fan_view=', showFan);

        var formData = {
            action: 'ibl_tour_manager_save_stop',
            nonce: iblTourManagerAdmin.nonce,
            id: stopId,
            tour_id: $('#tour_id').val(),
            venue_name: $('#venue_name').val(),
            address: $('#address').val(),
            city: $('#city').val(),
            state: $('#state').val(),
            zip: $('#zip').val(),
            full_address: $('#full_address').val(),
            stop_date: stopDate,
            stop_type: stopType,
            time_spent: timeSpent,
            doors_open_time: doorsOpenTime,
            sound_check_time: soundCheckTime,
            load_in_time: loadInTime,
            play_time: playTime,
            arrive_by_time: (stopType === 'ending_point') ? arriveByTime : '',
            buy_tickets_url: $('#buy_tickets_url').val(),
            flyer_image_id: $('#flyer_image_id').val() || '',
            is_tba: isTba ? '1' : '0',
            show_in_band_view: showBand ? '1' : '0',
            show_in_fan_view: showFan ? '1' : '0',
            ibl_save_show_in_band_view: showBand ? '1' : '0',
            ibl_save_show_in_fan_view: showFan ? '1' : '0',
            ibl_save_flags: JSON.stringify({
                is_tba: isTba ? 1 : 0,
                show_in_band_view: showBand ? 1 : 0,
                show_in_fan_view: showFan ? 1 : 0
            }),
            latitude: $('#latitude').val(),
            longitude: $('#longitude').val()
        };
        
        $.ajax({
            url: iblTourManagerAdmin.ajaxUrl,
            type: 'POST',
            data: formData,
            success: function(response) {
                console.log('Save stop response:', response);
                if (response && response.data && response.data.debug) {
                    console.log('Save stop debug:', response.data.debug);
                }
                if (response.success) {
                    // Use stop_id from response (supports both new and existing stops)
                    var savedStopId = (response.data && response.data.stop_id) ? response.data.stop_id : stopId;
                    if (!savedStopId) {
                        savedStopId = stopId;
                    }
                    
                    var isVenue = $('#stop_type').val() === 'venue';
                    var useTourDefault = $('#use-tour-default-setlist').is(':checked');
                    
                    function afterSetlistDone() {
                        showMessage('Stop saved successfully!', 'success', true);
                        $stopModal.hide();
                        setTimeout(function() {
                            location.reload();
                        }, 1000);
                    }
                    
                    if (isVenue && useTourDefault) {
                        // Using tour default: remove any venue-specific setlist so this stop follows tour default
                        var setlistId = $('#setlist-id').val();
                        if (setlistId && setlistId !== '0') {
                            $.ajax({
                                url: iblTourManagerAdmin.ajaxUrl,
                                type: 'POST',
                                data: {
                                    action: 'ibl_tour_manager_delete_setlist',
                                    id: setlistId,
                                    nonce: iblTourManagerAdmin.nonce
                                },
                                dataType: 'json',
                                success: function() { afterSetlistDone(); },
                                error: function() { afterSetlistDone(); }
                            });
                        } else {
                            afterSetlistDone();
                        }
                    } else if (isVenue && !useTourDefault) {
                        // Custom setlist for this venue: save it
                        saveSetlistData(savedStopId, afterSetlistDone);
                    } else {
                        afterSetlistDone();
                    }
                } else {
                    var errorMsg = 'Error saving stop';
                    if (response.data && response.data.message) {
                        errorMsg = 'Error: ' + response.data.message;
                    }
                    console.error('Save stop failed:', response);
                    showMessage(errorMsg, 'error', false);
                }
            },
            error: function(xhr, status, error) {
                console.error('Save stop AJAX error:', {xhr: xhr, status: status, error: error});
                var errorMsg = 'Error saving stop. ';
                if (xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) {
                    errorMsg += xhr.responseJSON.data.message;
                } else if (xhr.responseText) {
                    try {
                        var response = JSON.parse(xhr.responseText);
                        if (response.data && response.data.message) {
                            errorMsg += response.data.message;
                        }
                    } catch(e) {
                        errorMsg += 'Please check the console for details.';
                    }
                } else {
                    errorMsg += 'Status: ' + status + ', Error: ' + error;
                }
                showMessage(errorMsg, 'error', false);
            }
        });
    }
    
    // Delete stop
    function deleteStop(stopId) {
        $.ajax({
            url: iblTourManagerAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'ibl_tour_manager_delete_stop',
                nonce: iblTourManagerAdmin.nonce,
                id: stopId
            },
            success: function(response) {
                if (response.success) {
                    showMessage('Stop deleted successfully!', 'success');
                    setTimeout(function() {
                        location.reload();
                    }, 1000);
                } else {
                    showMessage(response.data.message || 'Error deleting stop', 'error');
                }
            },
            error: function() {
                showMessage('Error deleting stop', 'error');
            }
        });
    }
    
    // Geocode address
    function geocodeAddress(callback) {
        var address = $('#full_address').val() || 
                     ($('#address').val() + ', ' + $('#city').val() + ', ' + $('#state').val() + ' ' + $('#zip').val()).trim();
        
        if (!address) {
            if (callback) callback();
            return;
        }
        
        $.ajax({
            url: iblTourManagerAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'ibl_tour_manager_geocode_address',
                nonce: iblTourManagerAdmin.nonce,
                address: address
            },
            success: function(response) {
                if (response.success && response.data) {
                    $('#latitude').val(response.data.latitude);
                    $('#longitude').val(response.data.longitude);
                    if (response.data.formatted_address) {
                        $('#full_address').val(response.data.formatted_address);
                    }
                }
                if (callback) callback();
            },
            error: function() {
                if (callback) callback();
            }
        });
    }
    
    // Tour management functions
    function loadTourData(tourId) {
        $.ajax({
            url: iblTourManagerAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'ibl_tour_manager_get_tour',
                id: tourId,
                nonce: iblTourManagerAdmin.nonce
            },
            success: function(response) {
                console.log('Get tour response:', response);
                if (response.success && response.data) {
                    // Handle nested data structure: WordPress wraps data in response.data.data
                    var tour = response.data.data || response.data;
                    console.log('Loading tour data for edit - Actual tour object:', tour);
                    console.log('Tour object keys:', Object.keys(tour));
                    console.log('Tour ID value (direct):', tour.id);
                    console.log('Tour ID value (bracket):', tour['id']);
                    
                    // DON'T reset the form - manually clear only the fields we need to clear
                    // This ensures the ID field is never cleared
                    $('#tour_name, #tour_description').val('');
                    
                    // Set ID FIRST - this is critical for edit vs create
                    var tourId = tour.id || tour['id'] || '0';
                    
                    if (tourId === '0' || tourId === 0) {
                        console.error('WARNING: Tour ID is 0! This will create a new tour instead of editing!');
                        console.log('Full tour object (stringified):', JSON.stringify(tour, null, 2));
                    }
                    $('#tour-id').val(tourId);
                    console.log('Set tour-id to:', $('#tour-id').val(), 'from tour.id:', tour.id, 'tourId variable:', tourId);
                    
                    // Now populate all fields
                    $('#tour_name').val(tour.tour_name || '');
                    $('#tour_description').val(tour.description || '');
                    
                    // Load tour setlist
                    loadTourSetlistData(tourId);
                    
                    $('#tour-modal-title').text('Edit Tour');
                    // Show modal and ensure form is visible
                    $tourModal.show();
                    window.scrollTo(0, 0);
                    
                    // Small delay to ensure modal is fully rendered
                    setTimeout(function() {
                        $('#tour_name').focus();
                    }, 100);
                } else {
                    console.error('Failed to load tour:', response);
                    alert('Failed to load tour data: ' + (response.data && response.data.message ? response.data.message : 'Unknown error'));
                }
            },
            error: function(xhr, status, error) {
                console.error('Get tour error:', {xhr: xhr, status: status, error: error});
                alert('Error loading tour data. Please check the console for details.');
            }
        });
    }
    
    function saveTour() {
        var tourId = $('#tour-id').val();
        console.log('Saving tour - ID from form:', tourId, 'Type:', typeof tourId);
        
        var formData = {
            action: 'ibl_tour_manager_save_tour',
            nonce: iblTourManagerAdmin.nonce,
            id: tourId,
            tour_name: $('#tour_name').val(),
            description: $('#tour_description').val()
        };
        
        if (!formData.tour_name) {
            alert('Tour name is required');
            return;
        }
        
        $.ajax({
            url: iblTourManagerAdmin.ajaxUrl,
            type: 'POST',
            data: formData,
            success: function(response) {
                if (response.success) {
                    var savedTourId = response.data.tour_id || tourId;
                    // Save tour setlist
                    saveTourSetlistData(savedTourId, function(setlistSaved) {
                        if (!setlistSaved) {
                            return;
                        }
                        showMessage('Tour saved successfully!', 'success', true);
                        $tourModal.hide();
                        if (savedTourId && savedTourId > 0) {
                            // Redirect to page with tour selected
                            window.location.href = '?page=indie-backline-tour-manager&tour_id=' + savedTourId;
                        } else {
                            setTimeout(function() {
                                location.reload();
                            }, 1000);
                        }
                    });
                } else {
                    showMessage(response.data.message || 'Error saving tour', 'error', false);
                }
            },
            error: function() {
                showMessage('Error saving tour', 'error');
            }
        });
    }
    
    function deleteTour(tourId) {
        $.ajax({
            url: iblTourManagerAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'ibl_tour_manager_delete_tour',
                nonce: iblTourManagerAdmin.nonce,
                id: tourId
            },
            success: function(response) {
                if (response.success) {
                    showMessage('Tour deleted successfully!', 'success');
                    setTimeout(function() {
                        location.reload();
                    }, 1000);
                } else {
                    showMessage(response.data.message || 'Error deleting tour', 'error');
                }
            },
            error: function() {
                showMessage('Error deleting tour', 'error');
            }
        });
    }

    function unarchiveTour(tourId) {
        $.ajax({
            url: iblTourManagerAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'ibl_tour_manager_unarchive_tour',
                nonce: iblTourManagerAdmin.nonce,
                tour_id: tourId
            },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    showMessage(response.data && response.data.message ? response.data.message : 'Tour restored.', 'success');
                    setTimeout(function() {
                        location.reload();
                    }, 1000);
                } else {
                    showMessage(response.data && response.data.message ? response.data.message : 'Failed to restore tour.', 'error');
                }
            },
            error: function(xhr) {
                var msg = 'Failed to restore tour.';
                if (xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) {
                    msg = xhr.responseJSON.data.message;
                }
                showMessage(msg, 'error');
            }
        });
    }
    
    // Venue search function
    function searchVenue(query) {
        var $resultsDiv = $('#venue-search-results');
        $resultsDiv.html('<p>Searching...</p>').show();
        
        // Remove any existing click handlers
        $(document).off('click', '.venue-result');
        
        $.ajax({
            url: iblTourManagerAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'ibl_tour_manager_search_venue',
                nonce: iblTourManagerAdmin.nonce,
                query: query
            },
            success: function(response) {
                if (response.success && response.data.results) {
                    var results = response.data.results;
                    if (results.length === 0) {
                        $resultsDiv.html('<p>No venues found. Try a different search term.</p>');
                    } else {
                        // Store results in data attribute for later access
                        $resultsDiv.data('search-results', results);
                        
                        var html = '<p><strong>Select a venue:</strong></p><ul class="venue-results-list">';
                        for (var i = 0; i < results.length; i++) {
                            var venue = results[i];
                            html += '<li class="venue-result" data-index="' + i + '" role="button" tabindex="0">';
                            html += '<strong>' + escapeHtml(venue.name) + '</strong><br>';
                            html += '<small>' + escapeHtml(venue.formatted_address || (venue.address + ', ' + venue.city + ', ' + venue.state).trim()) + '</small>';
                            html += '</li>';
                        }
                        html += '</ul>';
                        $resultsDiv.html(html);

                        $resultsDiv.find('.venue-result').on('keydown', function(evt) {
                            if (evt.key === 'Enter' || evt.key === ' ') {
                                evt.preventDefault();
                                $(this).trigger('click');
                            }
                        });
                        
                        // Handle venue selection - bind directly to the elements
                        $resultsDiv.find('.venue-result').off('click').on('click', function(e) {
                            e.preventDefault();
                            e.stopPropagation();
                            
                            var $this = $(this);
                            var index = parseInt($this.data('index'));
                            var results = $resultsDiv.data('search-results');
                            
                            console.log('Venue clicked, index:', index, 'results:', results);
                            
                            if (results && results[index]) {
                                var venue = results[index];
                                console.log('Populating form with venue:', venue);
                                
                                // Populate form fields - use formatted_address if individual components are missing
                                if (venue.name) {
                                    $('#venue_name').val(venue.name).trigger('change');
                                }
                                
                                // If we have individual components, use them
                                if (venue.address || venue.city || venue.state || venue.zip) {
                                    if (venue.address) {
                                        $('#address').val(venue.address).trigger('change');
                                    }
                                    if (venue.city) {
                                        $('#city').val(venue.city).trigger('change');
                                    }
                                    if (venue.state) {
                                        $('#state').val(venue.state).trigger('change');
                                    }
                                    if (venue.zip) {
                                        $('#zip').val(venue.zip).trigger('change');
                                    }
                                }
                                
                                // Always set full address from formatted_address
                                var fullAddr = venue.formatted_address || '';
                                if (fullAddr) {
                                    $('#full_address').val(fullAddr).trigger('change');
                                    
                                    // If individual components are missing, try to parse from formatted_address
                                    if (!venue.address || !venue.city || !venue.state) {
                                        // Parse formatted address: "100 SW 3rd Ave, Fort Lauderdale, FL 33312, United States"
                                        var parts = fullAddr.split(',');
                                        if (parts.length >= 2) {
                                            // First part is usually street address
                                            if (!venue.address && parts[0]) {
                                                $('#address').val(parts[0].trim()).trigger('change');
                                            }
                                            // Second part is usually city
                                            if (!venue.city && parts[1]) {
                                                $('#city').val(parts[1].trim()).trigger('change');
                                            }
                                            // Third part might be state and zip
                                            if (parts.length >= 3 && parts[2]) {
                                                var stateZip = parts[2].trim().split(' ');
                                                if (stateZip.length >= 1 && !venue.state) {
                                                    $('#state').val(stateZip[0]).trigger('change');
                                                }
                                                if (stateZip.length >= 2 && !venue.zip) {
                                                    $('#zip').val(stateZip[1]).trigger('change');
                                                }
                                            }
                                        }
                                    }
                                }
                                
                                // Set coordinates
                                if (venue.latitude) {
                                    $('#latitude').val(venue.latitude).trigger('change');
                                }
                                if (venue.longitude) {
                                    $('#longitude').val(venue.longitude).trigger('change');
                                }
                                
                                // Hide results
                                $resultsDiv.hide();
                                
                                // Force validation check
                                setTimeout(function() {
                                    $('#venue_name, #address, #city, #state').each(function() {
                                        if ($(this).val()) {
                                            $(this).removeClass('error').addClass('valid');
                                        }
                                    });
                                }, 100);
                                
                                console.log('Form populated successfully');
                                console.log('Form values:', {
                                    venue_name: $('#venue_name').val(),
                                    address: $('#address').val(),
                                    city: $('#city').val(),
                                    state: $('#state').val(),
                                    zip: $('#zip').val()
                                });
                            } else {
                                console.error('Venue data not found for index:', index);
                            }
                        });
                    }
                } else {
                    $resultsDiv.html('<p>Search failed. Please try again.</p>');
                }
            },
            error: function() {
                $resultsDiv.html('<p>Error searching venues. Please try again.</p>');
            }
        });
    }
    
    function escapeHtml(text) {
        var map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return text ? text.replace(/[&<>"']/g, function(m) { return map[m]; }) : '';
    }
    
    function setSongMeta($row, bpm, songKey) {
        var bpmText = bpm ? ('BPM: ' + bpm) : '';
        var keyText = songKey ? ('Key: ' + songKey) : '';
        var parts = [];
        if (bpmText) parts.push(bpmText);
        if (keyText) parts.push(keyText);
        $row.find('.song-meta-display').text(parts.join(' | '));
        $row.find('.song-bpm').val(bpm ? parseInt(bpm, 10) : '');
        $row.find('.song-key').val(songKey || '');
    }

    function fetchAudioMetadata(audioId, $row) {
        if (!audioId || !$row || !$row.length) return;
        $.ajax({
            url: iblTourManagerAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'ibl_tour_manager_get_audio_meta',
                id: audioId,
                nonce: iblTourManagerAdmin.nonce
            },
            success: function(response) {
                if (response.success && response.data) {
                    if (response.data.bpm || response.data.song_key) {
                        setSongMeta($row, response.data.bpm, response.data.song_key);
                    }
                }
            }
        });
    }
    
    // Reset form
    function resetStopForm() {
        $stopForm[0].reset();
        $('#stop-id').val('0');
        var stopType = $('#stop_type').val() || 'venue';
        $('#stop_type').val(stopType);
        $('#is_tba').prop('checked', false);
        $('#show_in_band_view').prop('checked', true);
        $('#show_in_fan_view').prop('checked', stopType === 'venue');
        $('#latitude').val('');
        $('#longitude').val('');
        $('#full_address').val('');
        $('#buy_tickets_url').val('');
        $('#flyer_image_id').val('');
        $('#flyer-image-preview').empty();
        $('#flyer-image-upload-btn').text('Select Flyer Image');
        $('#flyer-image-remove-btn').hide();
        $('#time_spent').val('');
        $('#venue-search-results').hide();
        clearSetlistData();
        updateFormFields(stopType); // Show appropriate fields based on stop type
        updateTbaRequired();
    }
    
    // Setlist Management
    var setlistMediaFrame;
    var tourSetlistMediaFrame;
    var currentSetlistAudioType = null; // 'full' or song ID
    var currentSetlistAudioRow = null;
    
    // Initialize WordPress Media Library for setlist audio
    function initSetlistMediaLibrary() {
        if (setlistMediaFrame) {
            return;
        }
        
        setlistMediaFrame = wp.media({
            title: 'Select Audio File',
            button: {
                text: 'Use this audio file'
            },
            library: {
                type: 'audio'
            },
            multiple: false
        });
        
        setlistMediaFrame.on('select', function() {
            var attachment = setlistMediaFrame.state().get('selection').first().toJSON();
            var audioId = attachment.id;
            var audioUrl = attachment.url;
            var audioTitle = attachment.title || attachment.filename;
            if (currentSetlistAudioType === 'full') {
                $('#setlist_full_audio_id').val(audioId);
                $('#setlist-audio-preview').html(
                    '<p><strong>Selected:</strong> ' + escapeHtml(audioTitle) + '</p>' +
                    '<audio controls style="width: 100%; max-width: 400px;"><source src="' + escapeHtml(audioUrl) + '" type="' + escapeHtml(attachment.mime) + '"></audio>'
                );
                $('#setlist-audio-upload-btn').text('Change Audio File');
                $('#setlist-audio-remove-btn').show();
            } else if (currentSetlistAudioType) {
                // Song audio
                var songId = currentSetlistAudioType;
                var $songRow = currentSetlistAudioRow && currentSetlistAudioRow.length
                    ? currentSetlistAudioRow
                    : $('#song-row-' + songId);
                $songRow.find('.song-audio-id').val(audioId);
                $songRow.find('.song-audio-preview').html(
                    '<p style="margin: 0 0 6px;"><strong>Selected:</strong> ' + escapeHtml(audioTitle) + '</p>' +
                    '<audio controls style="width: 100%; max-width: 400px;"><source src="' + escapeHtml(audioUrl) + '" type="' + escapeHtml(attachment.mime || 'audio/mpeg') + '"></audio>'
                );
                $songRow.find('.song-audio-upload-btn').text('Change');
                $songRow.find('.song-audio-remove-btn').show();
                fetchAudioMetadata(audioId, $songRow);
            }
        });
    }
    
    // Gig flyer image (WordPress Media Library - image)
    var flyerMediaFrame;
    function initFlyerMediaLibrary() {
        if (flyerMediaFrame) {
            return;
        }
        flyerMediaFrame = wp.media({
            title: 'Select Flyer Image',
            button: { text: 'Use this image' },
            library: { type: 'image' },
            multiple: false
        });
        flyerMediaFrame.on('select', function() {
            var attachment = flyerMediaFrame.state().get('selection').first().toJSON();
            var imgId = attachment.id;
            var imgUrl = attachment.sizes && attachment.sizes.medium ? attachment.sizes.medium.url : attachment.url;
            $('#flyer_image_id').val(imgId);
            $('#flyer-image-preview').html('<p><strong>Selected:</strong> ' + escapeHtml(attachment.title || attachment.filename) + '</p><img src="' + escapeHtml(imgUrl) + '" alt="" style="max-width: 200px; height: auto;" />');
            $('#flyer-image-upload-btn').text('Change Flyer Image');
            $('#flyer-image-remove-btn').show();
        });
    }
    function loadFlyerPreview(imageId) {
        if (!imageId || typeof wp === 'undefined' || !wp.media || !wp.media.attachment) {
            return;
        }
        var attachment = wp.media.attachment(imageId);
        attachment.fetch().then(function() {
            var d = attachment.toJSON();
            if (d.url) {
                var thumbUrl = d.sizes && d.sizes.medium ? d.sizes.medium.url : d.url;
                $('#flyer-image-preview').html('<p><strong>Selected:</strong> ' + escapeHtml(d.title || d.filename) + '</p><img src="' + escapeHtml(thumbUrl) + '" alt="" style="max-width: 200px; height: auto;" />');
            }
        });
    }
    
    // Load setlist data for a stop (venue override)
    function loadSetlistData(stopId, tourId) {
        // Get tour_id from the form if not provided
        if (!tourId) {
            tourId = $('#tour_id').val();
        }
        
        // First check if venue has override setlist
        $.ajax({
            url: iblTourManagerAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'ibl_tour_manager_get_setlist',
                stop_id: stopId,
                nonce: iblTourManagerAdmin.nonce
            },
            success: function(response) {
                var setlist = response && response.data ? (response.data.data || response.data) : null;
                if (response.success && setlist && setlist.id) {
                    // Venue has its own setlist (custom override)
                    $('#use-tour-default-setlist').prop('checked', false);
                    $('#setlist-id').val(setlist.id);
                    $('#setlist-stop-id').val(stopId);
                    $('#setlist_name').val(setlist.name || '');
                    $('#setlist_notes').val(setlist.notes || '');
                    
                    if (setlist.full_setlist_audio_id) {
                        $('#setlist_full_audio_id').val(setlist.full_setlist_audio_id);
                        loadAudioPreview(setlist.full_setlist_audio_id, '#setlist-audio-preview', '#setlist-audio-upload-btn', '#setlist-audio-remove-btn');
                    }
                    
                    // Load songs
                    if (setlist.songs && setlist.songs.length > 0) {
                        $('#setlist-songs-list').empty();
                        setlist.songs.forEach(function(song) {
                            addSongRow(song, '#setlist-songs-list');
                        });
                        initSongSortable('#setlist-songs-list');
                    } else {
                        $('#setlist-songs-list').empty();
                    }
                } else {
                    // No override - use tour default
                    $('#use-tour-default-setlist').prop('checked', true);
                    clearSetlistData();
                    $('#setlist-id').val('0');
                    $('#setlist-stop-id').val(stopId);
                    
                    if (tourId) {
                        loadTourSetlistForStop(tourId);
                    }
                }
            },
            error: function() {
                clearSetlistData();
            }
        });
    }
    
    // Load tour setlist and auto-populate venue setlist fields (when using tour default)
    function loadTourSetlistForStop(tourId) {
        $.ajax({
            url: iblTourManagerAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'ibl_tour_manager_get_tour_setlist',
                tour_id: tourId,
                nonce: iblTourManagerAdmin.nonce
            },
            success: function(response) {
                var setlist = response && response.data ? (response.data.data || response.data) : null;
                if (response.success && setlist && setlist.id) {
                    $('#setlist_name').val(setlist.name || '');
                    $('#setlist_notes').val(setlist.notes || '');
                    $('#setlist_full_audio_id').val(setlist.full_setlist_audio_id || '');
                    $('#setlist-audio-preview').empty();
                    $('#setlist-audio-upload-btn').text(setlist.full_setlist_audio_id ? 'Change Audio File' : 'Select Audio File');
                    $('#setlist-audio-remove-btn').toggle(!!setlist.full_setlist_audio_id);
                    if (setlist.full_setlist_audio_id) {
                        loadAudioPreview(setlist.full_setlist_audio_id, '#setlist-audio-preview', '#setlist-audio-upload-btn', '#setlist-audio-remove-btn');
                    }
                    
                    $('#setlist-songs-list').empty();
                    if (setlist.songs && setlist.songs.length > 0) {
                        setlist.songs.forEach(function(song) {
                            var clonedSong = Object.assign({}, song, { id: null });
                            addSongRow(clonedSong, '#setlist-songs-list');
                        });
                        initSongSortable('#setlist-songs-list');
                    }
                }
            }
        });
    }
    
    // Load tour setlist data (for tour edit modal)
    function loadTourSetlistData(tourId) {
        $.ajax({
            url: iblTourManagerAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'ibl_tour_manager_get_tour_setlist',
                tour_id: tourId,
                nonce: iblTourManagerAdmin.nonce
            },
            success: function(response) {
                var setlist = response && response.data ? (response.data.data || response.data) : null;
                if (response.success && setlist && setlist.id) {
                    $('#tour-setlist-id').val(setlist.id);
                    $('#tour_setlist_name').val(setlist.name || '');
                    $('#tour_setlist_notes').val(setlist.notes || '');
                    
                    if (setlist.full_setlist_audio_id) {
                        $('#tour_setlist_full_audio_id').val(setlist.full_setlist_audio_id);
                        loadAudioPreview(setlist.full_setlist_audio_id, '#tour-setlist-audio-preview', '#tour-setlist-audio-upload-btn', '#tour-setlist-audio-remove-btn');
                    }
                    
                    // Load songs
                    if (setlist.songs && setlist.songs.length > 0) {
                        $('#tour-setlist-songs-list').empty();
                        setlist.songs.forEach(function(song) {
                            addSongRow(song, '#tour-setlist-songs-list', 'tour-');
                        });
                        initSongSortable('#tour-setlist-songs-list');
                    } else {
                        $('#tour-setlist-songs-list').empty();
                    }
                } else {
                    // No tour setlist exists yet
                    clearTourSetlistData();
                }
            },
            error: function() {
                clearTourSetlistData();
            }
        });
    }
    
    // Clear tour setlist data
    function clearTourSetlistData() {
        $('#tour-setlist-id').val('0');
        $('#tour_setlist_name').val('');
        $('#tour_setlist_notes').val('');
        $('#tour_setlist_full_audio_id').val('');
        $('#tour-setlist-audio-preview').empty();
        $('#tour-setlist-audio-upload-btn').text('Select Audio File');
        $('#tour-setlist-audio-remove-btn').hide();
        $('#tour-setlist-songs-list').empty();
    }
    
    // Helper function to load audio preview
    function loadAudioPreview(audioId, previewSelector, uploadBtnSelector, removeBtnSelector) {
        if (typeof wp !== 'undefined' && wp.media && wp.media.attachment) {
            var attachment = wp.media.attachment(audioId);
            attachment.fetch().then(function() {
                var attachmentData = attachment.toJSON();
                if (attachmentData.url) {
                    $(previewSelector).html(
                        '<p><strong>Selected:</strong> ' + escapeHtml(attachmentData.title || attachmentData.filename) + '</p>' +
                        '<audio controls style="width: 100%; max-width: 400px;"><source src="' + escapeHtml(attachmentData.url) + '" type="' + escapeHtml(attachmentData.mime || 'audio/mpeg') + '"></audio>'
                    );
                    $(uploadBtnSelector).text('Change Audio File');
                    $(removeBtnSelector).show();
                }
            });
        } else {
            $(previewSelector).html('<p>Audio file ID: ' + audioId + '</p>');
            $(uploadBtnSelector).text('Change Audio File');
            $(removeBtnSelector).show();
        }
    }
    
    // Clear setlist data
    function clearSetlistData() {
        $('#setlist-id').val('0');
        $('#setlist-stop-id').val('0');
        $('#setlist_name').val('');
        $('#setlist_notes').val('');
        $('#setlist_full_audio_id').val('');
        $('#setlist-audio-preview').empty();
        $('#setlist-audio-upload-btn').text('Select Audio File');
        $('#setlist-audio-remove-btn').hide();
        $('#setlist-songs-list').empty();
    }
    
    // Add song row
    function addSongRow(song, containerSelector, prefix) {
        song = song || {};
        prefix = prefix || '';
        containerSelector = containerSelector || '#setlist-songs-list';
        var songId = song.id || 'new-' + Date.now();
        var songName = song.song_name || '';
        var notes = song.notes || '';
        var audioId = song.audio_file_id || '';
        
        var $row = $('<div class="setlist-song-row" id="' + prefix + 'song-row-' + songId + '" data-song-id="' + songId + '">' +
            '<div style="display: flex; align-items: center; gap: 10px; margin-bottom: 10px; padding: 10px; border: 1px solid #ddd; background: #f9f9f9; cursor: move;">' +
            '<span class="dashicons dashicons-menu" style="cursor: move;"></span>' +
            '<input type="text" class="song-name regular-text" placeholder="Song Name" value="' + escapeHtml(songName) + '" required style="flex: 1;" />' +
            '<span class="song-meta-display" style="font-size: 0.9em; color: #666; min-width: 120px;"></span>' +
            '<button type="button" class="button song-audio-upload-btn">' + (audioId ? 'Change' : 'Audio') + '</button>' +
            '<button type="button" class="button song-audio-remove-btn" ' + (audioId ? '' : 'style="display:none;"') + '>Remove</button>' +
            '<button type="button" class="button delete-song-btn">Delete</button>' +
            '</div>' +
            '<div style="margin-left: 30px; margin-bottom: 10px;">' +
            '<textarea class="song-notes large-text" placeholder="Song notes..." rows="2" style="width: 100%;">' + escapeHtml(notes) + '</textarea>' +
            '</div>' +
            '<div class="song-audio-preview" style="margin-left: 30px; margin-bottom: 10px;"></div>' +
            '<input type="hidden" class="song-id" value="' + songId + '" />' +
            '<input type="hidden" class="song-bpm" value="' + (song.bpm != null && song.bpm !== '' ? parseInt(song.bpm, 10) : '') + '" />' +
            '<input type="hidden" class="song-key" value="' + (song.song_key || '') + '" />' +
            '<input type="hidden" class="song-audio-id" value="' + (audioId || '') + '" />' +
            '</div>');
        
        $(containerSelector).append($row);
        
        // Load audio preview if audio ID exists
        if (audioId && typeof wp !== 'undefined' && wp.media && wp.media.attachment) {
            var attachment = wp.media.attachment(audioId);
            attachment.fetch().then(function() {
                var attachmentData = attachment.toJSON();
                if (attachmentData.url) {
                    $row.find('.song-audio-preview').html(
                        '<p style="margin: 0 0 6px;"><strong>Selected:</strong> ' + escapeHtml(attachmentData.title || attachmentData.filename) + '</p>' +
                        '<audio controls style="width: 100%; max-width: 400px;"><source src="' + escapeHtml(attachmentData.url) + '" type="' + escapeHtml(attachmentData.mime || 'audio/mpeg') + '"></audio>'
                    );
                    fetchAudioMetadata(audioId, $row);
                }
            });
        }

        setSongMeta($row, song.bpm, song.song_key);
    }
    
    // Initialize song sortable
    function initSongSortable(containerSelector) {
        containerSelector = containerSelector || '#setlist-songs-list';
        $(containerSelector).sortable({
            handle: '.dashicons-menu, .setlist-song-row',
            axis: 'y',
            cursor: 'move',
            opacity: 0.6,
            update: function() {
                // Update song orders
                $(containerSelector + ' .setlist-song-row').each(function(index) {
                    $(this).find('.song-order').val(index);
                });
            }
        });
    }
    
    // Add song button (venue setlist)
    $(document).on('click', '#add-song-btn', function() {
        addSongRow(null, '#setlist-songs-list');
        initSongSortable('#setlist-songs-list');
    });
    
    // Add tour song button
    $(document).on('click', '#add-tour-song-btn', function() {
        addSongRow(null, '#tour-setlist-songs-list', 'tour-');
        initSongSortable('#tour-setlist-songs-list');
    });
    
    // Reset venue setlist to tour default
    $(document).on('click', '#reset-setlist-to-tour', function() {
        var setlistId = $('#setlist-id').val();
        var tourId = $('#tour_id').val();
        
        var reset = function() {
            clearSetlistData();
            $('#setlist-stop-id').val($('#stop-id').val());
            if (tourId) {
                loadTourSetlistForStop(tourId);
            }
        };
        
        if (setlistId && setlistId !== '0') {
            if (confirm('This will reset the venue setlist to the tour default. Continue?')) {
                $.ajax({
                    url: iblTourManagerAdmin.ajaxUrl,
                    type: 'POST',
                    data: {
                        action: 'ibl_tour_manager_delete_setlist',
                        id: setlistId,
                        nonce: iblTourManagerAdmin.nonce
                    },
                    success: function() {
                        $('#use-tour-default-setlist').prop('checked', true);
                        $('#setlist-id').val('0');
                        reset();
                    },
                    error: function() {
                        reset();
                    }
                });
            }
        } else {
            $('#use-tour-default-setlist').prop('checked', true);
            $('#setlist-id').val('0');
            reset();
        }
    });
    
    // Delete song button (works for both venue and tour setlists)
    $(document).on('click', '.delete-song-btn', function() {
        var $row = $(this).closest('.setlist-song-row');
        var songId = $row.find('.song-id').val();
        
        if (songId && songId.toString().indexOf('new-') !== 0) {
            // Existing song - delete via AJAX
            if (!confirm('Are you sure you want to delete this song?')) {
                return;
            }
            
            $.ajax({
                url: iblTourManagerAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'ibl_tour_manager_delete_setlist_song',
                    id: songId,
                    nonce: iblTourManagerAdmin.nonce
                },
                success: function(response) {
                    if (response.success) {
                        $row.remove();
                    } else {
                        alert('Failed to delete song: ' + (response.data && response.data.message ? response.data.message : 'Unknown error'));
                    }
                },
                error: function() {
                    alert('Error deleting song. Please try again.');
                }
            });
        } else {
            // New song - just remove from DOM
            $row.remove();
        }
    });
    
    // Setlist audio upload button (venue)
    $(document).on('click', '#setlist-audio-upload-btn', function(e) {
        e.preventDefault();
        initSetlistMediaLibrary();
        currentSetlistAudioType = 'full';
        setlistMediaFrame.open();
    });
    
    // Setlist audio remove button (venue)
    $(document).on('click', '#setlist-audio-remove-btn', function() {
        $('#setlist_full_audio_id').val('');
        $('#setlist-audio-preview').empty();
        $('#setlist-audio-upload-btn').text('Select Audio File');
        $('#setlist-audio-remove-btn').hide();
    });
    
    // Gig flyer image upload / remove
    $(document).on('click', '#flyer-image-upload-btn', function(e) {
        e.preventDefault();
        initFlyerMediaLibrary();
        flyerMediaFrame.open();
    });
    $(document).on('click', '#flyer-image-remove-btn', function() {
        $('#flyer_image_id').val('');
        $('#flyer-image-preview').empty();
        $('#flyer-image-upload-btn').text('Select Flyer Image');
        $('#flyer-image-remove-btn').hide();
    });
    
    // Tour setlist audio upload button
    $(document).on('click', '#tour-setlist-audio-upload-btn', function(e) {
        e.preventDefault();
        if (!tourSetlistMediaFrame) {
            tourSetlistMediaFrame = wp.media({
                title: 'Select Audio File',
                button: { text: 'Use this audio file' },
                library: { type: 'audio' },
                multiple: false
            });
            tourSetlistMediaFrame.on('select', function() {
                var attachment = tourSetlistMediaFrame.state().get('selection').first().toJSON();
                var audioId = attachment.id;
                var audioUrl = attachment.url;
                var audioTitle = attachment.title || attachment.filename;
                $('#tour_setlist_full_audio_id').val(audioId);
                $('#tour-setlist-audio-preview').html(
                    '<p><strong>Selected:</strong> ' + escapeHtml(audioTitle) + '</p>' +
                    '<audio controls style="width: 100%; max-width: 400px;"><source src="' + escapeHtml(audioUrl) + '" type="' + escapeHtml(attachment.mime) + '"></audio>'
                );
                $('#tour-setlist-audio-upload-btn').text('Change Audio File');
                $('#tour-setlist-audio-remove-btn').show();
            });
        }
        tourSetlistMediaFrame.open();
    });
    
    // Tour setlist audio remove button
    $(document).on('click', '#tour-setlist-audio-remove-btn', function() {
        $('#tour_setlist_full_audio_id').val('');
        $('#tour-setlist-audio-preview').empty();
        $('#tour-setlist-audio-upload-btn').text('Select Audio File');
        $('#tour-setlist-audio-remove-btn').hide();
    });
    
    // Song audio upload button (works for both venue and tour setlists)
    $(document).on('click', '.song-audio-upload-btn', function(e) {
        e.preventDefault();
        initSetlistMediaLibrary();
        var $row = $(this).closest('.setlist-song-row');
        currentSetlistAudioType = $row.find('.song-id').val();
        currentSetlistAudioRow = $row;
        setlistMediaFrame.open();
    });
    
    // Song audio remove button (works for both venue and tour setlists)
    $(document).on('click', '.song-audio-remove-btn', function() {
        var $row = $(this).closest('.setlist-song-row');
        $row.find('.song-audio-id').val('');
        $row.find('.song-audio-preview').empty();
        $row.find('.song-audio-upload-btn').text('Audio');
        $row.find('.song-audio-remove-btn').hide();
        setSongDuration($row, '');
        setSongMeta($row, '', '');
    });
    
    // Save tour setlist
    function saveTourSetlistData(tourId, callback) {
        if (!tourId) {
            tourId = $('#tour-id').val();
        }
        var normalizedTourId = parseInt(tourId, 10) || 0;
        if (!normalizedTourId) {
            console.error('Missing tour ID when saving tour setlist.', { tourId: tourId });
            showMessage('Tour ID is missing. Please reload and try again.', 'error', false);
            if (callback) callback(false);
            return;
        }

        var setlistId = $('#tour-setlist-id').val();
        var setlistName = $('#tour_setlist_name').val();
        var setlistNotes = $('#tour_setlist_notes').val();
        var fullAudioId = $('#tour_setlist_full_audio_id').val();
        
        // Save tour setlist
        $.ajax({
            url: iblTourManagerAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'ibl_tour_manager_save_setlist',
                id: setlistId,
                tour_id: normalizedTourId,
                name: setlistName,
                notes: setlistNotes,
                full_setlist_audio_id: fullAudioId,
                nonce: iblTourManagerAdmin.nonce
            },
            success: function(response) {
                if (response.success) {
                    var savedSetlistId = response.data && response.data.setlist_id ? parseInt(response.data.setlist_id) : (setlistId && setlistId !== '0' ? parseInt(setlistId) : null);
                    
                    if (!savedSetlistId || savedSetlistId === 0) {
                        console.error('Failed to get tour setlist ID from response:', response);
                        showMessage('Setlist saved but ID was missing. Please try again.', 'error', false);
                        if (callback) callback(false);
                        return;
                    }
                    
                    // Save all songs
                    var songsToSave = [];
                    $('#tour-setlist-songs-list .setlist-song-row').each(function(index) {
                        var $row = $(this);
                        var songId = $row.find('.song-id').val();
                        var songName = $row.find('.song-name').val();
                        var notes = $row.find('.song-notes').val();
                        var audioId = $row.find('.song-audio-id').val();
                        var bpm = parseInt($row.find('.song-bpm').val(), 10);
                        bpm = isNaN(bpm) ? null : bpm;
                        var songKey = $row.find('.song-key').val();
                        
                        if (songName && songName.trim()) {
                            songsToSave.push({
                                id: songId,
                                song_name: songName.trim(),
                                song_order: index,
                                notes: notes ? notes.trim() : '',
                                audio_file_id: audioId ? parseInt(audioId) : null,
                                bpm: bpm,
                                song_key: songKey ? songKey.trim() : ''
                            });
                        }
                    });
                    
                    // Save songs sequentially
                    var saveSongIndex = 0;
                    function saveNextSong() {
                        if (saveSongIndex >= songsToSave.length) {
                            if (callback) callback(true);
                            return;
                        }
                        
                        var song = songsToSave[saveSongIndex];
                        var songIdToSave = (song.id && song.id.toString().indexOf('new-') !== 0) ? parseInt(song.id) : 0;
                        
                        $.ajax({
                            url: iblTourManagerAdmin.ajaxUrl,
                            type: 'POST',
                            data: {
                                action: 'ibl_tour_manager_save_setlist_song',
                                id: songIdToSave,
                                setlist_id: savedSetlistId,
                                song_name: song.song_name,
                                song_order: song.song_order,
                                notes: song.notes,
                                audio_file_id: song.audio_file_id,
                                bpm: song.bpm,
                                song_key: song.song_key,
                                nonce: iblTourManagerAdmin.nonce
                            },
                            success: function(response) {
                                saveSongIndex++;
                                saveNextSong();
                            },
                            error: function() {
                                saveSongIndex++;
                                saveNextSong();
                            }
                        });
                    }
                    
                    if (songsToSave.length > 0) {
                        saveNextSong();
                    } else {
                        if (callback) callback(true);
                    }
                } else {
                    console.error('Failed to save tour setlist:', response);
                    var errorMessage = response && response.data && response.data.message ? response.data.message : 'Error saving tour setlist.';
                    showMessage(errorMessage, 'error', false);
                    if (callback) callback(false);
                }
            },
            error: function() {
                console.error('Error saving tour setlist');
                showMessage('Error saving tour setlist. Please try again.', 'error', false);
                if (callback) callback(false);
            }
        });
    }
    
    // Save setlist when saving stop (for venues)
    function saveSetlistData(stopId, callback) {
        console.log('saveSetlistData called', { stopId: stopId, stopType: $('#stop_type').val() });
        
        var stopType = $('#stop_type').val();
        
        if (stopType !== 'venue') {
            if (callback) callback();
            return;
        }
        
        if (!hasVenueSetlistData()) {
            if (callback) callback();
            return;
        }
        
        var setlistId = $('#setlist-id').val();
        var setlistName = $('#setlist_name').val();
        var setlistNotes = $('#setlist_notes').val();
        var fullAudioId = $('#setlist_full_audio_id').val();
        
        // Save setlist
        $.ajax({
            url: iblTourManagerAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'ibl_tour_manager_save_setlist',
                id: setlistId,
                stop_id: stopId,
                name: setlistName,
                notes: setlistNotes,
                full_setlist_audio_id: fullAudioId,
                nonce: iblTourManagerAdmin.nonce
            },
            success: function(response) {
                if (response.success) {
                    var savedSetlistId = response.data && response.data.setlist_id ? parseInt(response.data.setlist_id) : (setlistId && setlistId !== '0' ? parseInt(setlistId) : null);
                    
                    if (!savedSetlistId || savedSetlistId === 0) {
                        console.error('Failed to get setlist ID from response:', response);
                        if (callback) callback(); // Continue anyway
                        return;
                    }
                    
                    console.log('Saving songs for setlist ID:', savedSetlistId);
                    
                    // Save all songs
                    var songsToSave = [];
                    $('#setlist-songs-list .setlist-song-row').each(function(index) {
                        var $row = $(this);
                        var songId = $row.find('.song-id').val();
                        var songName = $row.find('.song-name').val();
                        var notes = $row.find('.song-notes').val();
                        var audioId = $row.find('.song-audio-id').val();
                        var bpm = parseInt($row.find('.song-bpm').val(), 10);
                        bpm = isNaN(bpm) ? null : bpm;
                        var songKey = $row.find('.song-key').val();
                        
                        if (songName && songName.trim()) {
                            songsToSave.push({
                                id: songId,
                                song_name: songName.trim(),
                                song_order: index,
                                notes: notes ? notes.trim() : '',
                                audio_file_id: audioId ? parseInt(audioId) : null,
                                bpm: bpm,
                                song_key: songKey ? songKey.trim() : ''
                            });
                        }
                    });
                    
                    console.log('Songs to save:', songsToSave.length, songsToSave);
                    
                    // Save songs sequentially
                    var saveSongIndex = 0;
                    function saveNextSong() {
                        if (saveSongIndex >= songsToSave.length) {
                            console.log('All songs saved');
                            if (callback) callback();
                            return;
                        }
                        
                        var song = songsToSave[saveSongIndex];
                        var songIdToSave = (song.id && song.id.toString().indexOf('new-') !== 0) ? parseInt(song.id) : 0;
                        
                        console.log('Saving song:', song.song_name, 'ID:', songIdToSave, 'setlist_id:', savedSetlistId);
                        
                        $.ajax({
                            url: iblTourManagerAdmin.ajaxUrl,
                            type: 'POST',
                            data: {
                                action: 'ibl_tour_manager_save_setlist_song',
                                id: songIdToSave,
                                setlist_id: savedSetlistId,
                                song_name: song.song_name,
                                song_order: song.song_order,
                                notes: song.notes,
                                audio_file_id: song.audio_file_id,
                                bpm: song.bpm,
                                song_key: song.song_key,
                                nonce: iblTourManagerAdmin.nonce
                            },
                            success: function(response) {
                                console.log('Song saved:', response);
                                saveSongIndex++;
                                saveNextSong();
                            },
                            error: function(xhr, status, error) {
                                console.error('Error saving song:', xhr, status, error);
                                saveSongIndex++;
                                saveNextSong(); // Continue even on error
                            }
                        });
                    }
                    
                    if (songsToSave.length > 0) {
                        saveNextSong();
                    } else {
                        console.log('No songs to save');
                        if (callback) callback();
                    }
                } else {
                    console.error('Failed to save setlist:', response);
                    if (callback) callback(); // Continue anyway
                }
            },
            error: function() {
                console.error('Error saving setlist');
                if (callback) callback(); // Continue anyway
            }
        });
    }

    function hasVenueSetlistData() {
        var hasSongs = $('#setlist-songs-list .setlist-song-row').length > 0;
        var hasName = ($('#setlist_name').val() || '').trim() !== '';
        var hasNotes = ($('#setlist_notes').val() || '').trim() !== '';
        var hasAudio = ($('#setlist_full_audio_id').val() || '').trim() !== '';
        return hasSongs || hasName || hasNotes || hasAudio;
    }
    
    // Format date for date input (returns '' for invalid or zero dates like 0000-00-00)
    function formatDateInput(date) {
        if (!date || isNaN(date.getTime())) return '';
        var year = date.getFullYear();
        if (year < 1970 || year > 2100) return '';
        var month = String(date.getMonth() + 1).padStart(2, '0');
        var day = String(date.getDate()).padStart(2, '0');
        return year + '-' + month + '-' + day;
    }
    
    // Format time for time input
    function formatTimeInput(date) {
        if (!date) return '';
        var hours = String(date.getHours()).padStart(2, '0');
        var minutes = String(date.getMinutes()).padStart(2, '0');
        return hours + ':' + minutes;
    }
    
    // Format datetime for datetime-local input (legacy support)
    function formatDateTimeLocal(datetime) {
        if (!datetime) return '';
        var date = new Date(datetime);
        var year = date.getFullYear();
        var month = String(date.getMonth() + 1).padStart(2, '0');
        var day = String(date.getDate()).padStart(2, '0');
        var hours = String(date.getHours()).padStart(2, '0');
        var minutes = String(date.getMinutes()).padStart(2, '0');
        return year + '-' + month + '-' + day + 'T' + hours + ':' + minutes;
    }
    
    // Show message
    function showMessage(message, type, autoHide) {
        autoHide = (autoHide !== undefined) ? autoHide : true;
        var safeMessage = escapeHtml(message || '');
        
        // Remove any existing messages
        $('.ibl-tour-manager-message').remove();
        
        // Create message element
        var $msg = $('<div class="ibl-tour-manager-message ' + type + '">' + 
                    '<strong>' + (type === 'error' ? 'Error: ' : 'Success: ') + '</strong>' + 
                    '<span>' + safeMessage + '</span>' +
                    (type === 'error' ? '<button type="button" class="ibl-tour-manager-close-msg" style="float: right; background: none; border: none; color: inherit; font-size: 20px; cursor: pointer; margin-left: 10px; padding: 0 5px;">&times;</button>' : '') +
                    '</div>');
        
        // Check if modals are visible
        var $stopModal = $('#stop-modal');
        var $tourModal = $('#tour-modal');
        var isModalOpen = $stopModal.is(':visible') || $tourModal.is(':visible');
        
        // Show in modal if modal is open, otherwise show at top of page
        if (isModalOpen) {
            // Show inside the visible modal, at the top of the form
            var $visibleModal = $stopModal.is(':visible') ? $stopModal : $tourModal;
            $visibleModal.find('form').prepend($msg);
        } else {
            // Show at top of page
            $('.wrap').prepend($msg);
        }
        
        // Scroll to message if needed (only if not in modal)
        if (!isModalOpen) {
            $('html, body').animate({
                scrollTop: $msg.offset().top - 20
            }, 300);
        }
        
        // Close button handler
        $msg.find('.ibl-tour-manager-close-msg').on('click', function() {
            $msg.fadeOut(function() {
                $msg.remove();
            });
        });
        
        // Auto-hide success messages, keep error messages until manually closed
        if (autoHide && type === 'success') {
            setTimeout(function() {
                $msg.fadeOut(function() {
                    $msg.remove();
                });
            }, 5000);
        }
    }
});
