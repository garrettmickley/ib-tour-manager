jQuery(document).ready(function($) {
    'use strict';
    
    var map;
    var markers = [];
    var directionsService;
    var directionsRenderer;
    // Handle multiple tour instances on the same page
    $('.ibl-tour-manager-frontend').each(function() {
        var $container = $(this);
        var tourId = $container.data('tour-id') || 0;
        var viewType = $container.data('view-type') || 'band';
        // Map old 'internal' to 'band' for backward compatibility
        if (viewType === 'internal') viewType = 'band';
        // Map old 'public' to 'fan' for backward compatibility
        if (viewType === 'public') viewType = 'fan';
        var dataVar = $container.data('tour-data');
        var stops = [];
        
        // Get stops from embedded data
        console.log('IB Tour Manager: Looking for data variable:', dataVar);
        console.log('IB Tour Manager: Available window variables:', Object.keys(window).filter(function(k) { return k.indexOf('tourTimerData') === 0; }));
        
        if (dataVar) {
            // Try to access the variable from window object
            var tourData = null;
            try {
                tourData = window[dataVar];
            } catch (e) {
                console.error('IB Tour Manager: Error accessing data variable:', e);
            }
            
            if (tourData) {
                stops = tourData.stops || [];
                tourId = tourData.tourId || tourId;
                viewType = tourData.viewType || viewType;
                console.log('IB Tour Manager: Found data variable, stops:', stops.length, 'tourId:', tourId, 'viewType:', viewType);
            } else {
                console.error('IB Tour Manager: Data variable not found:', dataVar, 'Type:', typeof dataVar);
                // Try to find any tourTimerData variable as fallback
                for (var key in window) {
                    if (key.indexOf('tourTimerData') === 0 && window[key] && window[key].tourId == tourId) {
                        console.log('IB Tour Manager: Found fallback data variable:', key);
                        tourData = window[key];
                        stops = tourData.stops || [];
                        viewType = tourData.viewType || viewType;
                        break;
                    }
                }
            }
        } else {
            console.error('IB Tour Manager: No data variable name found in data-tour-data attribute');
        }
        
        if (stops.length === 0) {
            console.log('IB Tour Manager: No stops found for tour ID:', tourId);
            $container.find('.tour-schedule-list').html('<p>No tour stops have been added yet.</p>');
            return;
        }
        
        console.log('IB Tour Manager: Initializing instance for tour ID:', tourId, 'stops:', stops.length, 'viewType:', viewType);
        
        // Initialize map for this instance
        initTourInstance($container, tourId, viewType, stops);
    });
    
    function initTourInstance($container, tourId, viewType, stops) {
        var map;
        var markers = [];
        var directionsService;
        var directionsRenderer;
        var mapId = 'ibl-tour-manager-map-' + tourId + '-' + Math.random().toString(36).substr(2, 9);
        var isFanView = viewType === 'public' || viewType === 'fan';

        function shouldShowStop(stop) {
            var showBand = stop.show_in_band_view;
            var showFan = stop.show_in_fan_view;
            var stopType = stop.stop_type || (stop.is_launching_point == 1 ? 'launching_point' : 'venue');
            if (isFanView) {
                if (showFan !== undefined && showFan !== null) return !!(showFan * 1);
                return stopType === 'venue';
            }
            // Band View: respect flag; fallback so venues always show if flag is missing or 0 (data glitch)
            if (showBand !== undefined && showBand !== null && (showBand * 1) === 1) return true;
            if (stopType === 'venue') return true;
            if (showBand !== undefined && showBand !== null) return false;
            return true;
        }

        $container.off('click.tourTimerMap').on('click.tourTimerMap', '.map-link', function(e) {
            e.preventDefault();
            var lat = parseFloat($(this).data('lat'));
            var lng = parseFloat($(this).data('lng'));
            var name = $(this).data('venueName') || '';
            if (!isNaN(lat) && !isNaN(lng)) {
                openInMapApp(lat, lng, name);
            }
        });

        $container.off('click.eventPassedOverlay').on('click.eventPassedOverlay', '.schedule-item.is-past-event', function(e) {
            if (!isTouchDevice()) {
                return;
            }

            // Keep links/buttons inside the card working normally.
            if ($(e.target).closest('a, button, input, select, textarea').length > 0) {
                return;
            }

            $(this).toggleClass('overlay-hidden');
        });
        
        // Create unique map container
        var $mapDiv = $container.find('.ibl-tour-manager-map');
        if ($mapDiv.length === 0) {
            $mapDiv = $container.find('.ibl-tour-manager-map-container > div');
        }
        $mapDiv.attr('id', mapId);
        
        // Initialize map when Google Maps is loaded
        function checkGoogleMaps() {
            if (typeof google !== 'undefined' && google.maps) {
                initMap();
            } else {
                setTimeout(checkGoogleMaps, 100);
            }
        }
        
        function initMap() {
            // Always calculate schedule first, even if no stops
            if (stops.length === 0) {
                console.log('IB Tour Manager: No stops in initMap');
                calculateSchedule();
                return;
            }
            
            console.log('IB Tour Manager: Initializing map with', stops.length, 'stops');
            
            // Initialize map
            var mapOptions = {
                zoom: 6,
                center: { lat: 39.8283, lng: -98.5795 }, // Center of USA
                mapTypeId: google.maps.MapTypeId.ROADMAP
            };
            
            map = new google.maps.Map(document.getElementById(mapId), mapOptions);
            directionsService = new google.maps.DirectionsService();
            directionsRenderer = new google.maps.DirectionsRenderer({
                map: map,
                suppressMarkers: false,
                polylineOptions: {
                    strokeColor: '#2271b1',
                    strokeWeight: 4
                }
            });
            
            // Process stops and calculate routes
            processStops();
        }
        
        function processStops() {
            if (stops.length === 0) {
                return;
            }
            
            // Sort stops by order
            stops.sort(function(a, b) {
                return parseInt(a.stop_order) - parseInt(b.stop_order);
            });
            
            // Create markers for all stops (filtered by display options for this view)
            var bounds = new google.maps.LatLngBounds();
            var waypoints = [];

            var stopsForMap = stops.filter(function(stop) {
                return shouldShowStop(stop);
            });

            stopsForMap.forEach(function(stop, index) {
            if (stop.latitude && stop.longitude) {
                var position = {
                    lat: parseFloat(stop.latitude),
                    lng: parseFloat(stop.longitude)
                };
                
                bounds.extend(position);
                
                // Create marker with improved label visibility
                // Use custom icon with embedded number for better readability
                var markerNumber = String(index + 1);
                var marker = new google.maps.Marker({
                    position: position,
                    map: map,
                    title: stop.venue_name,
                    animation: google.maps.Animation.DROP,
                    icon: {
                        url: 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(
                            '<svg width="48" height="48" xmlns="http://www.w3.org/2000/svg">' +
                            '<circle cx="24" cy="24" r="20" fill="#ea4335" stroke="#ffffff" stroke-width="3"/>' +
                            '<text x="24" y="30" font-family="Arial, sans-serif" font-size="18" font-weight="bold" fill="#ffffff" text-anchor="middle" dominant-baseline="middle">' + markerNumber + '</text>' +
                            '</svg>'
                        ),
                        scaledSize: new google.maps.Size(48, 48),
                        anchor: new google.maps.Point(24, 48)
                    }
                });
                
                // Note: Click listener removed - using info window button instead for better UX
                
                // Info window with improved styling (same for both Band View and Fan View)
                var isTbaStop = !!(stop.is_tba * 1);
                var stopDateForPopup = stop.stop_date || '';
                function isPlaceholderTimePopup(dt) {
                    if (!dt || !stopDateForPopup) return false;
                    return dt === stopDateForPopup + ' 12:00:00';
                }
                var venueName = stop.venue_name || stop.location_name || (isTbaStop ? 'TBA' : 'Location');
                var venueNameEscaped = venueName.replace(/'/g, "\\'").replace(/"/g, '&quot;');
                var popupAddrEmpty = !stop.full_address || stop.full_address.replace(/[,.\s]/g, '') === '';
                var fullAddress = popupAddrEmpty ? (isTbaStop ? '' : 'Address not available') : stop.full_address;
                
                var infoContent = '<div style="padding: 0; min-width: 280px; font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;">' +
                            '<div style="background: #2271b1; color: #fff; padding: 16px; margin: 0; border-radius: 4px 4px 0 0;">' +
                            '<h3 style="margin: 0; padding: 0; font-size: 18px; font-weight: 700; color: #fff; line-height: 1.3;">' + 
                            (window.escapeHtml || escapeHtml)(venueName) + '</h3>' +
                            '</div>' +
                            '<div style="padding: 16px; background: #fff;">';
                
                if (fullAddress) {
                    infoContent += '<div style="margin-bottom: 12px; padding-bottom: 12px; border-bottom: 1px solid #e0e0e0;">' +
                            '<strong style="display: block; color: #333; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 6px;">Address</strong>' +
                            '<span style="color: #555; font-size: 14px; line-height: 1.5;">' + 
                            (window.escapeHtml || escapeHtml)(fullAddress) + '</span>' +
                            '</div>';
                }
                
                // Add times for Band View
                if (!isFanView) {
                    var popupLoadIn = (stop.load_in_time && !isPlaceholderTimePopup(stop.load_in_time)) ? stop.load_in_time : null;
                    var popupPlay = (stop.play_time && !isPlaceholderTimePopup(stop.play_time)) ? stop.play_time : null;
                    var popupHasAnyTime = !!(popupLoadIn || popupPlay || stop.doors_open_time || stop.sound_check_time);
                    if (isTbaStop && !popupHasAnyTime) {
                        infoContent += '<div style="margin-bottom: 12px; padding-bottom: 12px; border-bottom: 1px solid #e0e0e0;">' +
                            '<span style="color: #666; font-size: 14px; font-style: italic;">Details TBA</span>' +
                            '</div>';
                    } else {
                        if (popupLoadIn) {
                            var loadInTimeStr = formatDateTime(new Date(popupLoadIn));
                            infoContent += '<div style="margin-bottom: 12px; padding-bottom: 12px; border-bottom: 1px solid #e0e0e0;">' +
                                '<strong style="display: block; color: #333; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 6px;">Load-in</strong>' +
                                '<span style="color: #2271b1; font-size: 15px; font-weight: 600;">' + loadInTimeStr + '</span>' +
                                '</div>';
                        }
                        if (popupPlay) {
                            var playTimeStr = formatDateTime(new Date(popupPlay));
                            infoContent += '<div style="margin-bottom: 12px; padding-bottom: 12px; border-bottom: 1px solid #e0e0e0;">' +
                                '<strong style="display: block; color: #333; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 6px;">Play Time</strong>' +
                                '<span style="color: #2271b1; font-size: 15px; font-weight: 600;">' + playTimeStr + '</span>' +
                                '</div>';
                        }
                    }
                } else {
                    // Fan View: show doors open or play time
                    var fanPopupPlay = (stop.play_time && !(isTbaStop && isPlaceholderTimePopup(stop.play_time))) ? stop.play_time : null;
                    if (stop.doors_open_time) {
                        var doorsOpenTime = formatDateTime(new Date(stop.doors_open_time));
                        infoContent += '<div style="margin-bottom: 12px; padding-bottom: 12px; border-bottom: 1px solid #e0e0e0;">' +
                            '<strong style="display: block; color: #333; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 6px;">Doors Open</strong>' +
                            '<span style="color: #2271b1; font-size: 15px; font-weight: 600;">' + doorsOpenTime + '</span>' +
                            '</div>';
                    } else if (fanPopupPlay) {
                        var playTimeStr2 = formatDateTime(new Date(fanPopupPlay));
                        infoContent += '<div style="margin-bottom: 12px; padding-bottom: 12px; border-bottom: 1px solid #e0e0e0;">' +
                            '<strong style="display: block; color: #333; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 6px;">Show Time</strong>' +
                            '<span style="color: #2271b1; font-size: 15px; font-weight: 600;">' + playTimeStr2 + '</span>' +
                            '</div>';
                    } else if (isTbaStop) {
                        infoContent += '<div style="margin-bottom: 12px; padding-bottom: 12px; border-bottom: 1px solid #e0e0e0;">' +
                            '<span style="color: #666; font-size: 14px; font-style: italic;">Details TBA</span>' +
                            '</div>';
                    }
                }
                
                infoContent += '<div style="margin-top: 16px;">';
                
                // Open in Maps button - styled to match Fan View (white bg, orange border)
                var openMapsOnClick = 'openInMapApp(' + position.lat + ',' + position.lng + ',\'' + venueNameEscaped + '\'); return false;';
                infoContent += '<a href="#" onclick="' + openMapsOnClick + '" style="display: block; width: 100%; padding: 12px 16px; background: #fff; color: #ff6b35; font-weight: 600; text-decoration: none; border: 2px solid #ff6b35; border-radius: 4px; text-align: center; font-size: 14px; transition: all 0.2s; box-sizing: border-box;">Open in Maps</a>';
                
                // Add Buy Tickets link if available (Fan View or Band View)
                if (stop.buy_tickets_url && stop.buy_tickets_url.trim() !== '') {
                    infoContent += '<a href="' + escapeHtml(stop.buy_tickets_url) + '" target="_blank" rel="noopener noreferrer" style="display: block; width: 100%; margin-top: 8px; padding: 12px 16px; background: #2271b1; color: #fff; font-weight: 600; text-decoration: none; border: 2px solid #2271b1; border-radius: 4px; text-align: center; font-size: 14px; transition: all 0.2s; box-sizing: border-box;">Buy Tickets</a>';
                } else if (isFanView) {
                    // Debug: log if URL is missing in map popup
                    console.log('Fan View Map: No buy_tickets_url for stop:', stop.venue_name, 'URL value:', stop.buy_tickets_url);
                }
                
                infoContent += '</div></div></div>';
                
                var infoWindow = new google.maps.InfoWindow({
                    content: infoContent
                });
                
                marker.addListener('click', function() {
                    infoWindow.open(map, marker);
                });
                
                markers.push(marker);
                
                // Add to waypoints (skip first and last)
                if (index > 0 && index < stops.length - 1) {
                    waypoints.push({
                        location: position,
                        stopover: true
                    });
                }
            }
            });
            
            // Fit map to bounds
            if (bounds.isEmpty() === false) {
                map.fitBounds(bounds);
            }
            
            // Calculate route if we have multiple stops (only in Band View, not Fan View)
            if (!isFanView && stops.length > 1) {
                calculateRoute(waypoints);
            }
            
            // Calculate and display schedule
            calculateSchedule();
        }
        
        function calculateRoute(waypoints) {
            if (stops.length < 2) {
                // Still calculate schedule even if we can't calculate route
                calculateSchedule();
                return;
            }
            
            var origin = null;
            var destination = null;
        
            // Get origin (first stop with coordinates)
            for (var i = 0; i < stops.length; i++) {
                if (stops[i].latitude && stops[i].longitude) {
                    origin = {
                        lat: parseFloat(stops[i].latitude),
                        lng: parseFloat(stops[i].longitude)
                    };
                    break;
                }
            }
            
            // Get destination (last stop with coordinates)
            for (var i = stops.length - 1; i >= 0; i--) {
                if (stops[i].latitude && stops[i].longitude) {
                    destination = {
                        lat: parseFloat(stops[i].latitude),
                        lng: parseFloat(stops[i].longitude)
                    };
                    break;
                }
            }
            
            if (!origin || !destination) {
                return;
            }
            
            var request = {
                origin: origin,
                destination: destination,
                waypoints: waypoints,
                optimizeWaypoints: false,
                travelMode: google.maps.TravelMode.DRIVING,
                unitSystem: google.maps.UnitSystem.IMPERIAL
            };
            
            directionsService.route(request, function(result, status) {
                if (status === 'OK') {
                    if (!isFanView) {
                        directionsRenderer.setDirections(result);
                    }
                    
                    // Store route data for schedule calculations
                    storeRouteData(result);
                } else {
                    console.error('Directions request failed: ' + status);
                    // Still calculate schedule even if route fails
                    calculateSchedule();
                }
            });
        }
        
        var routeData = {};
        
        function storeRouteData(result) {
            var route = result.routes[0];
            var legs = route.legs;
            
            routeData = {};
            var currentIndex = 0;
            
            for (var i = 0; i < legs.length; i++) {
                var leg = legs[i];
                var fromIndex = currentIndex;
                var toIndex = currentIndex + 1;
                
                // Find corresponding stops
                var fromStop = null;
                var toStop = null;
                
                for (var j = 0; j < stops.length; j++) {
                    if (stops[j].latitude && stops[j].longitude) {
                        var stopPos = {
                            lat: parseFloat(stops[j].latitude),
                            lng: parseFloat(stops[j].longitude)
                        };
                        
                        if (isNearPosition(stopPos, leg.start_location)) {
                            fromStop = stops[j];
                        }
                        if (isNearPosition(stopPos, leg.end_location)) {
                            toStop = stops[j];
                        }
                    }
                }
                
                if (fromStop && toStop) {
                    var key = fromStop.id + '_' + toStop.id;
                    routeData[key] = {
                        duration: leg.duration.value, // in seconds
                        distance: leg.distance.value, // in meters
                        from: fromStop,
                        to: toStop
                    };
                }
                
                currentIndex++;
            }
            
            // Recalculate schedule with route data
            calculateSchedule();
        }
        
        function isNearPosition(pos1, pos2) {
            var lat1 = typeof pos1.lat === 'function' ? pos1.lat() : pos1.lat;
            var lng1 = typeof pos1.lng === 'function' ? pos1.lng() : pos1.lng;
            var lat2 = typeof pos2.lat === 'function' ? pos2.lat() : pos2.lat;
            var lng2 = typeof pos2.lng === 'function' ? pos2.lng() : pos2.lng;
            
            var threshold = 0.01; // ~1km
            return Math.abs(lat1 - lat2) < threshold && Math.abs(lng1 - lng2) < threshold;
        }
        
        function calculateSchedule() {
            try {
                console.log('IB Tour Manager: calculateSchedule() called, stops.length:', stops ? stops.length : 0, 'isFanView:', isFanView);
                var scheduleHtml = '';

            // Filter stops by display options for this view
            var stopsToDisplay = stops.filter(function(stop) {
                return shouldShowStop(stop);
            });

            console.log('IB Tour Manager: stopsToDisplay.length:', stopsToDisplay.length);
            
            for (var i = 0; i < stopsToDisplay.length; i++) {
                var stop = stopsToDisplay[i];
                var stopType = stop.stop_type || (stop.is_launching_point == 1 ? 'launching_point' : 'venue');
                var isTba = !!(stop.is_tba * 1);
                var stopDateStr = stop.stop_date || '';
                var departureTime = null;
                var travelTime = null;
                var distance = null;

                function isPlaceholderTime(dt, dateStr) {
                    if (!dt) return false;
                    var d = dateStr || stopDateStr;
                    if (!d) return false;
                    return dt === d + ' 12:00:00';
                }

                function isEmptyAddress(addr) {
                    if (!addr) return true;
                    return addr.replace(/[,.\s]/g, '') === '';
                }

                var loadInTime = (stopType === 'venue' && stop.load_in_time && !isPlaceholderTime(stop.load_in_time)) ? new Date(stop.load_in_time) : null;
                var playTime = (stopType === 'venue' && stop.play_time && !isPlaceholderTime(stop.play_time)) ? new Date(stop.play_time) : null;
                // Ending point: optional "arrive by" time (stored in load_in_time; midnight = no time set)
                var endingArriveByTime = (stopType === 'ending_point' && stop.load_in_time && stop.load_in_time !== stopDateStr + ' 00:00:00') ? new Date(stop.load_in_time) : null;
                
                // Calculate departure time from previous stop (for Band View)
                // Calculate for venues, stops, and ending points that have an arrive-by time
                var shouldCalcDeparture = i > 0 && !isFanView && stopType !== 'launching_point' &&
                    (stopType === 'venue' || stopType === 'stop' || (stopType === 'ending_point' && endingArriveByTime));
                if (shouldCalcDeparture) {
                    var currentIndex = stops.findIndex(function(s) { return s.id === stop.id; });
                    var prevStop = currentIndex > 0 ? stops[currentIndex - 1] : null;
                    var prevStopWithLoc = null;
                    for (var p = currentIndex - 1; p >= 0; p--) {
                        if (stops[p].latitude && stops[p].longitude) {
                            prevStopWithLoc = stops[p];
                            break;
                        }
                    }
                    var stopHasLoc = !!(stop.latitude && stop.longitude);
                    
                    if (prevStop) {
                        var prevStopType = prevStop.stop_type || (prevStop.is_launching_point == 1 ? 'launching_point' : 'venue');
                        var key = (prevStopWithLoc && stopHasLoc) ? (prevStopWithLoc.id + '_' + stop.id) : null;
                        
                        // Determine target time based on current stop type
                        var targetTime = null;
                        if (stopType === 'venue') {
                            if (loadInTime) {
                                targetTime = loadInTime;
                            } else if (playTime) {
                                targetTime = playTime;
                            }
                        } else if (stopType === 'stop') {
                            // For stops, only use times that were explicitly set (not placeholders)
                            if (stop.load_in_time && !isPlaceholderTime(stop.load_in_time)) {
                                targetTime = new Date(stop.load_in_time);
                            } else if (stop.play_time && !isPlaceholderTime(stop.play_time)) {
                                targetTime = new Date(stop.play_time);
                            }
                        } else if (stopType === 'ending_point' && endingArriveByTime) {
                            targetTime = endingArriveByTime;
                        }
                        
                        // Only calculate departure time if we have a target time and (for route) current stop has location
                        if (targetTime) {
                            // Calculate time spent at previous stop (if it was a stop type)
                            var prevTimeSpent = 0;
                            if (prevStopType === 'stop' && prevStop.time_spent) {
                                prevTimeSpent = parseInt(prevStop.time_spent) * 60; // Convert minutes to seconds
                            }
                            
                            // Try to get route data first (only when both prev and current have location)
                            if (key && routeData[key]) {
                                travelTime = routeData[key].duration; // in seconds
                                distance = routeData[key].distance; // in meters
                                
                                // Calculate departure time: target time minus travel time minus buffer (30 min) minus time spent at previous stop
                                var bufferTime = 30 * 60; // 30 minutes in seconds
                                var totalTimeNeeded = travelTime + bufferTime + prevTimeSpent; // in seconds
                                departureTime = new Date(targetTime.getTime() - (totalTimeNeeded * 1000));
                                
                                // Check if departure time is before previous stop's end time
                                var prevEndTime = null;
                                var prevDateStr = prevStop.stop_date || '';
                                if (prevStopType === 'venue' && prevStop.play_time && !isPlaceholderTime(prevStop.play_time, prevDateStr)) {
                                    prevEndTime = new Date(prevStop.play_time);
                                } else if (prevStopType === 'stop' && prevStop.load_in_time && !isPlaceholderTime(prevStop.load_in_time, prevDateStr) && prevStop.time_spent) {
                                    var prevArrival = new Date(prevStop.load_in_time);
                                    var prevTimeSpentMs = parseInt(prevStop.time_spent) * 60 * 1000;
                                    prevEndTime = new Date(prevArrival.getTime() + prevTimeSpentMs);
                                } else if (prevStopType === 'launching_point' && prevStop.load_in_time) {
                                    prevEndTime = new Date(prevStop.load_in_time);
                                }
                                
                                if (prevEndTime) {
                                    var timeAvailable = targetTime.getTime() - prevEndTime.getTime();
                                    var timeNeeded = totalTimeNeeded * 1000;
                                    
                                    if (timeAvailable < timeNeeded) {
                                        stop.impossibleSchedule = true;
                                        stop.timeShortage = (timeNeeded - timeAvailable) / 1000 / 3600;
                                        departureTime = new Date(prevEndTime.getTime() + (5 * 60 * 1000));
                                    }
                                }
                            } else {
                                // Fallback: estimate travel time using straight-line distance
                                if (prevStop.latitude && prevStop.longitude && stop.latitude && stop.longitude) {
                                    var prevPos = {
                                        lat: parseFloat(prevStop.latitude),
                                        lng: parseFloat(prevStop.longitude)
                                    };
                                    var currPos = {
                                        lat: parseFloat(stop.latitude),
                                        lng: parseFloat(stop.longitude)
                                    };
                                    
                                    var straightDistance = 0;
                                    if (typeof google !== 'undefined' && google.maps && google.maps.geometry && google.maps.geometry.spherical) {
                                        straightDistance = google.maps.geometry.spherical.computeDistanceBetween(
                                            new google.maps.LatLng(prevPos.lat, prevPos.lng),
                                            new google.maps.LatLng(currPos.lat, currPos.lng)
                                        );
                                    } else {
                                        // Fallback: Haversine formula
                                        var R = 6371000; // Earth radius in meters
                                        var dLat = (currPos.lat - prevPos.lat) * Math.PI / 180;
                                        var dLng = (currPos.lng - prevPos.lng) * Math.PI / 180;
                                        var a = Math.sin(dLat/2) * Math.sin(dLat/2) +
                                                Math.cos(prevPos.lat * Math.PI / 180) * Math.cos(currPos.lat * Math.PI / 180) *
                                                Math.sin(dLng/2) * Math.sin(dLng/2);
                                        var c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
                                        straightDistance = R * c;
                                    }
                                    
                                    // Estimate: assume average speed of 60 mph
                                    var estimatedTime = (straightDistance / 1609.34) / 60 * 3600; // convert to seconds
                                    travelTime = estimatedTime;
                                    distance = straightDistance;
                                    
                                    var bufferTime = 30 * 60; // 30 minutes buffer
                                    var totalTimeNeeded = travelTime + bufferTime + prevTimeSpent; // in seconds
                                    departureTime = new Date(targetTime.getTime() - (totalTimeNeeded * 1000));
                                    
                                    // Check if departure time is before previous stop's end time
                                    var prevEndTime = null;
                                    var prevDateStr2 = prevStop.stop_date || '';
                                    if (prevStopType === 'venue' && prevStop.play_time && !isPlaceholderTime(prevStop.play_time, prevDateStr2)) {
                                        prevEndTime = new Date(prevStop.play_time);
                                    } else if (prevStopType === 'stop' && prevStop.load_in_time && !isPlaceholderTime(prevStop.load_in_time, prevDateStr2) && prevStop.time_spent) {
                                        var prevArrival = new Date(prevStop.load_in_time);
                                        var prevTimeSpentMs = parseInt(prevStop.time_spent) * 60 * 1000;
                                        prevEndTime = new Date(prevArrival.getTime() + prevTimeSpentMs);
                                    } else if (prevStopType === 'launching_point' && prevStop.load_in_time) {
                                        prevEndTime = new Date(prevStop.load_in_time);
                                    }
                                    
                                    if (prevEndTime && targetTime) {
                                        var timeAvailable = targetTime.getTime() - prevEndTime.getTime();
                                        var timeNeeded = totalTimeNeeded * 1000;
                                        
                                        if (timeAvailable < timeNeeded) {
                                            stop.impossibleSchedule = true;
                                            stop.timeShortage = (timeNeeded - timeAvailable) / 1000 / 3600;
                                            departureTime = new Date(prevEndTime.getTime() + (5 * 60 * 1000));
                                        }
                                    }
                                } else {
                                    // If no coordinates, still calculate based on time difference as fallback
                                    var prevEndTime = null;
                                    var prevDateStr3 = prevStop.stop_date || '';
                                    if (prevStopType === 'venue' && prevStop.load_in_time && !isPlaceholderTime(prevStop.load_in_time, prevDateStr3)) {
                                        prevEndTime = new Date(prevStop.load_in_time);
                                    } else if (prevStopType === 'stop' && prevStop.load_in_time && !isPlaceholderTime(prevStop.load_in_time, prevDateStr3)) {
                                        prevEndTime = new Date(prevStop.load_in_time);
                                    }
                                    
                                    if (prevEndTime && targetTime) {
                                        var timeDiff = targetTime.getTime() - prevEndTime.getTime();
                                        // Assume at least 1 hour travel + 30 min buffer + time spent
                                        var minTravel = (90 + (prevTimeSpent / 60)) * 60 * 1000; // in milliseconds
                                        if (timeDiff > minTravel) {
                                            departureTime = new Date(targetTime.getTime() - minTravel);
                                            travelTime = 60 * 60; // 1 hour in seconds (estimated)
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
                
                var primaryEventDate = getPrimaryEventDate(stop, stopType, isFanView);
                var isPastEvent = !!(primaryEventDate && primaryEventDate.getTime() < Date.now());

                // Build schedule item HTML
                scheduleHtml += '<div class="schedule-item' + (isPastEvent ? ' is-past-event' : '') + '">';
                if (isPastEvent) {
                    scheduleHtml += '<div class="event-passed-overlay"><span>EVENT PASSED</span></div>';
                }
                
                // Show type indicator
                if (stopType === 'launching_point') {
                    scheduleHtml += '<div class="launching-point-badge">';
                    scheduleHtml += '🚀 ' + escapeHtml('LAUNCHING POINT') + ' 🚀';
                    scheduleHtml += '</div>';
                } else if (stopType === 'stop') {
                    scheduleHtml += '<div class="stop-badge">';
                    scheduleHtml += '⛽ ' + escapeHtml('STOP') + ' - ' + (isTba && !stop.time_spent ? 'TBA' : (stop.time_spent || 0) + ' minutes');
                    scheduleHtml += '</div>';
                }
                
                // Show impossible schedule warning at the top
                if (stop.impossibleSchedule) {
                    var currentIndex = stops.findIndex(function(s) { return s.id === stop.id; });
                    var prevStop = currentIndex > 0 ? stops[currentIndex - 1] : null;
                    if (!prevStop) {
                        // Can't show warning without previous stop, but still display the stop
                        stop.impossibleSchedule = false;
                    } else {
                    var prevStopType = prevStop.stop_type || (prevStop.is_launching_point == 1 ? 'launching_point' : 'venue');
                    var prevEndTime = null;
                    var prevDateStr4 = prevStop.stop_date || '';
                    if (prevStopType === 'venue' && prevStop.play_time && !isPlaceholderTime(prevStop.play_time, prevDateStr4)) {
                        prevEndTime = new Date(prevStop.play_time);
                    } else if (prevStopType === 'stop' && prevStop.load_in_time && !isPlaceholderTime(prevStop.load_in_time, prevDateStr4) && prevStop.time_spent) {
                        var prevArrival = new Date(prevStop.load_in_time);
                        prevEndTime = new Date(prevArrival.getTime() + (parseInt(prevStop.time_spent) * 60 * 1000));
                    }
                    
                    var timeAvailable = prevEndTime ? (targetTime.getTime() - prevEndTime.getTime()) / 1000 / 3600 : 0; // hours
                    var timeNeeded = ((travelTime || 0) + (30 * 60) + (prevStopType === 'stop' && prevStop.time_spent ? parseInt(prevStop.time_spent) * 60 : 0)) / 3600; // hours
                    var hoursShort = stop.timeShortage.toFixed(1);
                    
                    scheduleHtml += '<div class="impossible-schedule-warning">';
                    scheduleHtml += '⚠️ IMPOSSIBLE SCHEDULE ⚠️<br>';
                    scheduleHtml += 'Travel time required: ' + timeNeeded.toFixed(1) + ' hours<br>';
                    scheduleHtml += 'Time available: ' + timeAvailable.toFixed(1) + ' hours<br>';
                    scheduleHtml += '<span class="warning-large">Short by: ' + hoursShort + ' hours</span>';
                    scheduleHtml += '</div>';
                    }
                }
                
                scheduleHtml += '<div class="schedule-item-header">';
                // Only show stop numbers in Band View, not Fan View
                if (!isFanView) {
                    if (stopType === 'launching_point') {
                        scheduleHtml += '<div class="schedule-item-number launching-point-number">🚀</div>';
                    } else if (stopType === 'ending_point') {
                        scheduleHtml += '<div class="schedule-item-number ending-point-number">🏁</div>';
                    } else {
                        scheduleHtml += '<div class="schedule-item-number">' + stop.stop_order + '</div>';
                    }
                }
                scheduleHtml += '<div class="schedule-item-title">';
                scheduleHtml += '<h4>' + escapeHtml(isTba && !stop.venue_name ? 'TBA' : (stop.venue_name || '')) + '</h4>';
                var addrDisplay = isEmptyAddress(stop.full_address) ? (isTba ? '' : '') : stop.full_address;
                if (addrDisplay) {
                    scheduleHtml += '<p class="venue-address">' + escapeHtml(addrDisplay) + '</p>';
                }
                scheduleHtml += '</div>';
                scheduleHtml += '</div>';
                
                scheduleHtml += '<div class="schedule-item-details">';
                
                if (isFanView) {
                    // Fan View: only show venue, address, date, doors open (venues only)
                    var fanPlayTime = (stop.play_time && !isPlaceholderTime(stop.play_time)) ? stop.play_time : null;
                    if (stop.doors_open_time) {
                        var doorsOpenTime = new Date(stop.doors_open_time);
                        scheduleHtml += '<div class="detail-row">';
                        scheduleHtml += '<span class="detail-label">Date:</span>';
                        scheduleHtml += '<span class="detail-value">' + formatDate(doorsOpenTime) + '</span>';
                        scheduleHtml += '</div>';
                        scheduleHtml += '<div class="detail-row">';
                        scheduleHtml += '<span class="detail-label">Doors Open:</span>';
                        scheduleHtml += '<span class="detail-value">' + formatTime(doorsOpenTime) + '</span>';
                        scheduleHtml += '</div>';
                    } else if (fanPlayTime) {
                        var fanPlayDate = new Date(fanPlayTime);
                        scheduleHtml += '<div class="detail-row">';
                        scheduleHtml += '<span class="detail-label">Date:</span>';
                        scheduleHtml += '<span class="detail-value">' + formatDate(fanPlayDate) + '</span>';
                        scheduleHtml += '</div>';
                        scheduleHtml += '<div class="detail-row">';
                        scheduleHtml += '<span class="detail-label">Show Time:</span>';
                        scheduleHtml += '<span class="detail-value">' + formatTime(fanPlayDate) + '</span>';
                        scheduleHtml += '</div>';
                    } else if (isTba) {
                        if (stopDateStr) {
                            var tbaDate = new Date(stopDateStr + 'T00:00:00');
                            scheduleHtml += '<div class="detail-row">';
                            scheduleHtml += '<span class="detail-label">Date:</span>';
                            scheduleHtml += '<span class="detail-value">' + formatDate(tbaDate) + '</span>';
                            scheduleHtml += '</div>';
                        }
                        scheduleHtml += '<div class="detail-row">';
                        scheduleHtml += '<span class="detail-value" style="font-style: italic;">Details TBA</span>';
                        scheduleHtml += '</div>';
                    }
                    
                    // Buy Tickets link (Fan View only)
                    // Always show Buy Tickets link if URL exists, or show a placeholder if it doesn't
                    if (stop.buy_tickets_url && stop.buy_tickets_url.trim() !== '') {
                        scheduleHtml += '<div class="detail-row">';
                        scheduleHtml += '<a href="' + escapeHtml(stop.buy_tickets_url) + '" target="_blank" rel="noopener noreferrer" class="button button-primary">Buy Tickets</a>';
                        scheduleHtml += '</div>';
                    } else {
                        // Debug: log if URL is missing
                        console.log('Fan View: No buy_tickets_url for stop:', stop.venue_name, 'URL value:', stop.buy_tickets_url);
                    }
                    // Fan View: show gig flyer image if set
                    if (stop.flyer_url && stop.flyer_url.trim() !== '') {
                        scheduleHtml += '<div class="schedule-item-flyer schedule-item-flyer-fan">';
                        scheduleHtml += '<a href="' + escapeHtml(stop.flyer_url) + '" target="_blank" rel="noopener noreferrer" class="flyer-link">';
                        scheduleHtml += '<img src="' + escapeHtml(stop.flyer_url) + '" alt="Gig flyer" class="flyer-image" loading="lazy" />';
                        scheduleHtml += '</a>';
                        scheduleHtml += '</div>';
                    }
                } else {
                    // Band View: show all details including departure time
                    if (i > 0 && departureTime) {
                        // Show departure time prominently for all stops except launching points
                        var currentIndex = stops.findIndex(function(s) { return s.id === stop.id; });
                        var prevStop = currentIndex > 0 ? stops[currentIndex - 1] : null;
                        var prevLocName = prevStop ? (prevStop.venue_name || (prevStop.is_tba * 1 ? 'TBA' : '')) : 'Previous Location';
                        if (!prevLocName) prevLocName = 'Previous Location';
                        var now = new Date();
                        var timeUntilDeparture = departureTime.getTime() - now.getTime();
                        var isUrgent = timeUntilDeparture < 3600000; // Less than 1 hour
                        var isPast = timeUntilDeparture < 0; // Already passed
                        
                        scheduleHtml += '<div class="departure-time' + (isUrgent && !isPast ? ' warning' : isPast ? ' past' : '') + '">';
                        scheduleHtml += '<div class="departure-label">LEAVE FROM:</div>';
                        scheduleHtml += '<div class="departure-location">' + escapeHtml(prevLocName) + '</div>';
                        scheduleHtml += '<div class="departure-datetime">' + formatDateTime(departureTime) + '</div>';
                        if (isPast) {
                            scheduleHtml += '<div class="departure-status">(Time has passed)</div>';
                        } else if (isUrgent) {
                            scheduleHtml += '<div class="departure-status urgent">⚠️ URGENT - Leave soon!</div>';
                        }
                        scheduleHtml += '</div>';
                    } else if (stopType === 'launching_point') {
                        // Launching point - show that this is the starting location
                        scheduleHtml += '<div class="departure-time launching-point-time">';
                        scheduleHtml += '<div class="departure-title">🚀 LAUNCHING POINT 🚀</div>';
                        scheduleHtml += '<div class="departure-description">This is your starting location, not a venue</div>';
                        scheduleHtml += '</div>';
                    } else if (stopType === 'ending_point') {
                        // Ending point - show that this is the ending location; show arrive-by time if set
                        scheduleHtml += '<div class="departure-time ending-point-time">';
                        scheduleHtml += '<div class="departure-title">🏁 ENDING POINT 🏁</div>';
                        scheduleHtml += '<div class="departure-description">This is your ending location, not a venue</div>';
                        if (endingArriveByTime) {
                            scheduleHtml += '<div class="detail-row" style="margin-top:8px;">';
                            scheduleHtml += '<span class="detail-label">Arrive by:</span>';
                            scheduleHtml += '<span class="detail-value">' + formatDateTime(endingArriveByTime) + '</span>';
                            scheduleHtml += '</div>';
                        }
                        scheduleHtml += '</div>';
                    }
                    
                    // Show details based on stop type
                    if (stopType === 'venue') {
                        var hasAnyRealTime = !!(loadInTime || playTime || stop.doors_open_time || stop.sound_check_time);
                        if (isTba && !hasAnyRealTime) {
                            if (stopDateStr) {
                                var tbaBandDate = new Date(stopDateStr + 'T00:00:00');
                                scheduleHtml += '<div class="detail-row">';
                                scheduleHtml += '<span class="detail-label">Date:</span>';
                                scheduleHtml += '<span class="detail-value">' + formatDate(tbaBandDate) + '</span>';
                                scheduleHtml += '</div>';
                            }
                            scheduleHtml += '<div class="detail-row">';
                            scheduleHtml += '<span class="detail-value" style="font-style: italic;">Details TBA</span>';
                            scheduleHtml += '</div>';
                        } else {
                            if (loadInTime) {
                                scheduleHtml += '<div class="detail-row">';
                                scheduleHtml += '<span class="detail-label">Load-in Time:</span>';
                                scheduleHtml += '<span class="detail-value">' + formatDateTime(loadInTime) + '</span>';
                                scheduleHtml += '</div>';
                            }
                            
                            if (playTime) {
                                scheduleHtml += '<div class="detail-row">';
                                scheduleHtml += '<span class="detail-label">Play Time:</span>';
                                scheduleHtml += '<span class="detail-value">' + formatDateTime(playTime) + '</span>';
                                scheduleHtml += '</div>';
                            }
                            
                            if (stop.doors_open_time) {
                                var doorsOpenTime = new Date(stop.doors_open_time);
                                scheduleHtml += '<div class="detail-row">';
                                scheduleHtml += '<span class="detail-label">Doors Open:</span>';
                                scheduleHtml += '<span class="detail-value">' + formatDateTime(doorsOpenTime) + '</span>';
                                scheduleHtml += '</div>';
                            }
                            
                            if (stop.sound_check_time) {
                                var soundCheckTime = new Date(stop.sound_check_time);
                                scheduleHtml += '<div class="detail-row">';
                                scheduleHtml += '<span class="detail-label">Sound Check:</span>';
                                scheduleHtml += '<span class="detail-value">' + formatDateTime(soundCheckTime) + '</span>';
                                scheduleHtml += '</div>';
                            }
                        }
                        // Band View: flyer thumbnail + download link
                        if (stop.flyer_url && stop.flyer_url.trim() !== '') {
                            scheduleHtml += '<div class="schedule-item-flyer schedule-item-flyer-band">';
                            scheduleHtml += '<span class="detail-label">Flyer:</span>';
                            scheduleHtml += '<span class="detail-value">';
                            scheduleHtml += '<a href="' + escapeHtml(stop.flyer_url) + '" target="_blank" rel="noopener noreferrer" class="flyer-download-link" download>';
                            if (stop.flyer_thumbnail_url) {
                                scheduleHtml += '<img src="' + escapeHtml(stop.flyer_thumbnail_url) + '" alt="Gig flyer" class="flyer-thumbnail" loading="lazy" /> ';
                            }
                            scheduleHtml += 'Download flyer</a>';
                            scheduleHtml += '</span>';
                            scheduleHtml += '</div>';
                        }
                    } else if (stopType === 'stop') {
                        // Show arrival time and time spent for stops
                        if (stop.load_in_time) {
                            var arrivalTime = new Date(stop.load_in_time);
                            scheduleHtml += '<div class="detail-row">';
                            scheduleHtml += '<span class="detail-label">Arrival Time:</span>';
                            scheduleHtml += '<span class="detail-value">' + formatDateTime(arrivalTime) + '</span>';
                            scheduleHtml += '</div>';
                        }
                        if (stop.time_spent) {
                            scheduleHtml += '<div class="detail-row">';
                            scheduleHtml += '<span class="detail-label">Time Spent:</span>';
                            scheduleHtml += '<span class="detail-value">' + stop.time_spent + ' minutes</span>';
                            scheduleHtml += '</div>';
                        }
                        if (departureTime) {
                            scheduleHtml += '<div class="detail-row">';
                            scheduleHtml += '<span class="detail-label">Departure Time:</span>';
                            scheduleHtml += '<span class="detail-value">' + formatDateTime(departureTime) + '</span>';
                            scheduleHtml += '</div>';
                        }
                    }
                    
                    if (travelTime) {
                        scheduleHtml += '<div class="detail-row">';
                        scheduleHtml += '<span class="detail-label">Travel Time:</span>';
                        scheduleHtml += '<span class="detail-value">' + formatDuration(travelTime) + '</span>';
                        scheduleHtml += '</div>';
                    }
                    
                    if (distance) {
                        scheduleHtml += '<div class="detail-row">';
                        scheduleHtml += '<span class="detail-label">Distance:</span>';
                        scheduleHtml += '<span class="detail-value">' + formatDistance(distance) + '</span>';
                        scheduleHtml += '</div>';
                    }
                }
                
                if (stop.latitude && stop.longitude) {
                    var position = {
                        lat: parseFloat(stop.latitude),
                        lng: parseFloat(stop.longitude)
                    };
                    scheduleHtml += '<a href="#" class="map-link" data-lat="' + position.lat + '" data-lng="' + position.lng + '" data-venue-name="' + escapeHtml(stop.venue_name || '') + '">Open in Maps</a>';
                }
                
                scheduleHtml += '</div>';
                scheduleHtml += '</div>';
            }
            
            var $scheduleList = $container.find('.tour-schedule-list');
            if ($scheduleList.length === 0) {
                console.error('IB Tour Manager: Schedule list element not found! Container:', $container[0]);
            } else {
                console.log('IB Tour Manager: Setting schedule HTML, length:', scheduleHtml.length, 'stops:', stopsToDisplay.length);
                $scheduleList.html(scheduleHtml);
                if (scheduleHtml.length === 0) {
                    console.warn('IB Tour Manager: scheduleHtml is empty! stopsToDisplay.length:', stopsToDisplay.length);
                }
            }
            
            // Gas estimate (Band View only)
            if (!isFanView) {
                var totalMeters = 0;
                for (var k in routeData) {
                    if (routeData[k] && routeData[k].distance) {
                        totalMeters += routeData[k].distance;
                    }
                }
                var totalMiles = totalMeters / 1609.34;
                var opts = (typeof iblTourManagerFrontend !== 'undefined' && iblTourManagerFrontend) ? iblTourManagerFrontend : {};
                var gasPrice = opts.gasPrice != null && opts.gasPrice > 0 ? parseFloat(opts.gasPrice) : null;
                var gasPriceLabel = (opts.gasPriceLabel || '').replace(/[&<>"']/g, function(m) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m] || m; });
                var mpg = opts.mpg != null && opts.mpg > 0 ? parseFloat(opts.mpg) : null;
                
                var gasHtml = '';
                if (totalMiles > 0 && mpg && gasPrice) {
                    var gallons = totalMiles / mpg;
                    var cost = gallons * gasPrice;
                    gasHtml += '<div class="ibl-tour-manager-gas-estimate-inner">';
                    gasHtml += '<strong>Estimated gas:</strong> ~$' + cost.toFixed(0) + ' (' + gallons.toFixed(1) + ' gal @ $' + gasPrice.toFixed(2) + '/gal' + (gasPriceLabel ? ' ' + gasPriceLabel : '') + ', ' + totalMiles.toFixed(0) + ' mi)';
                    gasHtml += '<p class="ibl-tour-manager-gas-helper">Update your gas price in ' + (opts.settingsUrl ? '<a href="' + escapeHtml(opts.settingsUrl) + '">IB Tour Manager &rarr; Settings</a>' : 'IB Tour Manager &rarr; Settings') + ' or check <a href="https://gasprices.aaa.com/" target="_blank" rel="noopener noreferrer">AAA</a> / <a href="https://www.gasbuddy.com/" target="_blank" rel="noopener noreferrer">GasBuddy</a> before your tour.</p>';
                    gasHtml += '</div>';
                } else if (totalMiles > 0) {
                    gasHtml += '<div class="ibl-tour-manager-gas-estimate-inner">';
                    gasHtml += '<strong>Total distance:</strong> ' + totalMiles.toFixed(0) + ' mi. Set MPG and gas price in IB Tour Manager &rarr; Settings for a cost estimate.';
                    gasHtml += '</div>';
                } else {
                    gasHtml += '<div class="ibl-tour-manager-gas-estimate-inner">Gas estimate will appear when the route has been calculated.</div>';
                }
                $container.find('.ibl-tour-manager-gas-estimate').html(gasHtml);
            } else {
                $container.find('.ibl-tour-manager-gas-estimate').empty();
            }
            } catch (e) {
                console.error('IB Tour Manager: Error in calculateSchedule():', e, e.stack);
                console.error('IB Tour Manager: Error details - stops:', stops, 'stopsToDisplay:', typeof stopsToDisplay !== 'undefined' ? stopsToDisplay : 'undefined');
            }
        }
        
        // Helper functions (scoped to this instance)
        function formatDateTime(date) {
            if (!date) return '';
            var d = new Date(date);
            var options = {
                year: 'numeric',
                month: 'short',
                day: 'numeric',
                hour: 'numeric',
                minute: '2-digit',
                hour12: true
            };
            return d.toLocaleString('en-US', options);
        }
        
        function formatDate(date) {
            if (!date) return '';
            var d = new Date(date);
            var options = {
                year: 'numeric',
                month: 'long',
                day: 'numeric'
            };
            return d.toLocaleDateString('en-US', options);
        }
        
        function formatTime(date) {
            if (!date) return '';
            var d = new Date(date);
            var options = {
                hour: 'numeric',
                minute: '2-digit',
                hour12: true
            };
            return d.toLocaleTimeString('en-US', options);
        }
        
        function formatDuration(seconds) {
            var hours = Math.floor(seconds / 3600);
            var minutes = Math.floor((seconds % 3600) / 60);
            
            if (hours > 0) {
                return hours + ' hr ' + minutes + ' min';
            } else {
                return minutes + ' min';
            }
        }
        
        function formatDistance(meters) {
            var miles = meters / 1609.34;
            if (miles < 1) {
                return Math.round(miles * 5280) + ' ft';
            } else {
                return miles.toFixed(1) + ' mi';
            }
        }

        function getPrimaryEventDate(stop, stopType, isFanView) {
            var candidates = [];
            var sd = stop.stop_date || '';

            if (isFanView) {
                candidates = [stop.play_time, stop.doors_open_time, stop.load_in_time];
            } else if (stopType === 'venue') {
                candidates = [stop.play_time, stop.load_in_time, stop.doors_open_time, stop.sound_check_time];
            } else {
                candidates = [stop.load_in_time, stop.play_time, stop.doors_open_time];
            }

            for (var i = 0; i < candidates.length; i++) {
                if (!candidates[i]) continue;
                if (sd && candidates[i] === sd + ' 12:00:00') continue;
                var parsed = new Date(candidates[i]);
                if (!isNaN(parsed.getTime())) return parsed;
            }

            return null;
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

        function isTouchDevice() {
            return ('ontouchstart' in window) ||
                (navigator.maxTouchPoints && navigator.maxTouchPoints > 0) ||
                (window.matchMedia && window.matchMedia('(hover: none)').matches);
        }
        
        // Check if schedule list element exists
        var $scheduleCheck = $container.find('.tour-schedule-list');
        console.log('IB Tour Manager: Schedule list element check - found:', $scheduleCheck.length, 'container:', $container[0]);
        if ($scheduleCheck.length === 0) {
            console.error('IB Tour Manager: Schedule list element NOT FOUND in container!');
            console.error('IB Tour Manager: Container HTML:', $container.html().substring(0, 500));
        }
        
        // Always calculate schedule immediately (don't wait for map)
        calculateSchedule();
        
        // Start checking for Google Maps
        checkGoogleMaps();
    }
    
    // Global functions
    window.openInMapApp = function(lat, lng, name) {
        // Detect device and open appropriate map app
        var userAgent = navigator.userAgent || navigator.vendor || window.opera;
        var isIOS = /iPad|iPhone|iPod/.test(userAgent) && !window.MSStream;
        var isAndroid = /android/i.test(userAgent);
        
        var url;
        if (isIOS) {
            // iOS - try Apple Maps
            url = 'maps://maps.apple.com/?q=' + encodeURIComponent(name || '') + '&ll=' + lat + ',' + lng;
        } else if (isAndroid) {
            // Android - use Google Maps
            url = 'geo:' + lat + ',' + lng + '?q=' + encodeURIComponent(name || '');
        } else {
            // Desktop - open Google Maps in browser
            url = 'https://www.google.com/maps/search/?api=1&query=' + lat + ',' + lng;
        }
        if (isIOS || isAndroid) {
            window.location.href = url;
            return;
        }

        window.open(url, '_blank');
    };
    
    // Global helper for info windows
    window.escapeHtml = function(text) {
        var map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return text ? text.replace(/[&<>"']/g, function(m) { return map[m]; }) : '';
    };
    
});
