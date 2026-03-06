/**
 * IB Tour Manager – Setlists admin page (standalone setlist library)
 */
(function($) {
    'use strict';

    // Fallback config if localize didn't run (e.g. script order)
    var config = typeof iblTourManagerSetlists !== 'undefined' ? iblTourManagerSetlists : {
        ajaxUrl: typeof iblTourManagerAdmin !== 'undefined' ? iblTourManagerAdmin.ajaxUrl : '',
        nonce: typeof iblTourManagerAdmin !== 'undefined' ? iblTourManagerAdmin.nonce : '',
        isPremium: false,
        maxActiveSetlists: 1,
        i18n: {}
    };

    $(document).ready(function() {
    var setlistMediaFrame = null;
    var currentSetlistAudioType = null;
    var currentSetlistAudioRow = null;

    function escapeHtml(text) {
        if (text == null) return '';
        var div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    var $modal = $('#setlist-modal');
    var $form = $('#setlist-form');
    var $setlistId = $('#standalone-setlist-id');
    var $setlistName = $('#standalone-setlist-name');
    var $setlistNotes = $('#standalone-setlist-notes');
    var $fullAudioId = $('#standalone-setlist-full-audio-id');
    var $songsList = $('#standalone-setlist-songs-list');
    var $modalTitle = $('#setlist-modal-title');

    // Add New Setlist
    $('#add-setlist-btn').on('click', function() {
        if ($(this).prop('disabled')) {
            if (config.i18n && config.i18n.freeLimitReached) {
                alert(config.i18n.freeLimitReached);
            }
            return;
        }
        resetSetlistForm();
        $setlistId.val('0');
        $modalTitle.text('Add Setlist');
        $modal.show();
    });

    // Edit Setlist
    $(document).on('click', '.edit-setlist-btn', function() {
        var id = $(this).data('id');
        loadSetlist(id);
    });

    // Save Setlist
    $('#save-standalone-setlist-btn').on('click', function() {
        saveSetlist();
    });

    // Close modal
    $modal.find('.close-modal, .cancel-modal').on('click', function() {
        $modal.hide();
    });

    // Archive
    $(document).on('click', '.archive-setlist-btn', function() {
        var id = $(this).data('id');
        if (!(config.i18n && config.i18n.confirmArchive) || confirm(config.i18n.confirmArchive)) {
            archiveSetlist(id);
        }
    });

    // Restore
    $(document).on('click', '.restore-setlist-btn', function() {
        var id = $(this).data('id');
        restoreSetlist(id);
    });

    // Delete
    $(document).on('click', '.delete-setlist-btn', function() {
        var id = $(this).data('id');
        if (!(config.i18n && config.i18n.confirmDelete) || confirm(config.i18n.confirmDelete)) {
            deleteSetlist(id);
        }
    });

    function resetSetlistForm() {
        $form[0].reset();
        $setlistId.val('0');
        $setlistName.val('');
        $setlistNotes.val('');
        $fullAudioId.val('');
        $('#standalone-setlist-audio-preview').empty();
        $('#standalone-setlist-audio-upload-btn').text('Select Audio File');
        $('#standalone-setlist-audio-remove-btn').hide();
        $songsList.empty();
    }

    function loadSetlist(id) {
        $.ajax({
            url: config.ajaxUrl,
            type: 'POST',
            data: {
                action: 'ibl_tour_manager_get_standalone_setlist',
                id: id,
                nonce: config.nonce
            },
            dataType: 'json',
            success: function(response) {
                if (response.success && response.data && response.data.data) {
                    var setlist = response.data.data;
                    $setlistId.val(setlist.id);
                    $setlistName.val(setlist.name || '');
                    $setlistNotes.val(setlist.notes || '');
                    $fullAudioId.val(setlist.full_setlist_audio_id || '');
                    if (setlist.full_setlist_audio_id) {
                        loadAudioPreview(setlist.full_setlist_audio_id);
                    } else {
                        $('#standalone-setlist-audio-preview').empty();
                        $('#standalone-setlist-audio-remove-btn').hide();
                    }
                    $('#standalone-setlist-audio-upload-btn').text(setlist.full_setlist_audio_id ? 'Change Audio File' : 'Select Audio File');
                    $songsList.empty();
                    if (setlist.songs && setlist.songs.length) {
                        setlist.songs.forEach(function(song) {
                            appendSongRow(song);
                        });
                    }
                    initSortable();
                    $modalTitle.text('Edit Setlist');
                    $modal.show();
                } else {
                    alert('Could not load setlist.');
                }
            },
            error: function() {
                alert('Error loading setlist. Please try again.');
            }
        });
    }

    function loadAudioPreview(attachmentId) {
        if (typeof wp === 'undefined' || !wp.media || !wp.media.attachment) {
            $('#standalone-setlist-audio-preview').html('<p>Audio selected</p>');
            $('#standalone-setlist-audio-remove-btn').show();
            return;
        }
        var attachment = wp.media.attachment(attachmentId);
        attachment.fetch().then(function() {
            var d = attachment.toJSON();
            $('#standalone-setlist-audio-preview').html(
                '<p><strong>Selected:</strong> ' + escapeHtml(d.title || d.filename) + '</p>' +
                (d.url ? '<audio controls style="width:100%;max-width:400px;"><source src="' + escapeHtml(d.url) + '" type="' + escapeHtml(d.mime || 'audio/mpeg') + '"></audio>' : '')
            );
            $('#standalone-setlist-audio-remove-btn').show();
        });
    }

    function appendSongRow(song) {
        song = song || {};
        var songId = song.id || ('new-' + Date.now() + '-' + Math.random().toString(36).slice(2, 9));
        var songName = song.song_name || '';
        var notes = song.notes || '';
        var audioId = song.audio_file_id || '';
        var $row = $('<div class="setlist-song-row standalone-song-row" data-song-id="' + songId + '">' +
            '<div style="display:flex;align-items:center;gap:10px;margin-bottom:10px;padding:10px;border:1px solid #ddd;background:#f9f9f9;cursor:move;">' +
            '<span class="dashicons dashicons-menu" style="cursor:move;"></span>' +
            '<input type="text" class="song-name regular-text" placeholder="Song Name" value="' + escapeHtml(songName) + '" required style="flex:1;" />' +
            '<span class="song-meta-display" style="font-size:0.9em;color:#666;min-width:120px;"></span>' +
            '<button type="button" class="button song-audio-upload-btn">' + (audioId ? 'Change' : 'Audio') + '</button>' +
            '<button type="button" class="button song-audio-remove-btn" ' + (audioId ? '' : 'style="display:none;"') + '>Remove</button>' +
            '<button type="button" class="button delete-standalone-song-btn">Delete</button>' +
            '</div>' +
            '<div style="margin-left:30px;margin-bottom:10px;">' +
            '<textarea class="song-notes large-text" placeholder="Song notes..." rows="2" style="width:100%;">' + escapeHtml(notes) + '</textarea>' +
            '</div>' +
            '<div class="song-audio-preview" style="margin-left:30px;margin-bottom:10px;"></div>' +
            '<input type="hidden" class="song-id" value="' + songId + '" />' +
            '<input type="hidden" class="song-bpm" value="' + (song.bpm != null && song.bpm !== '' ? song.bpm : '') + '" />' +
            '<input type="hidden" class="song-key" value="' + (song.song_key || '') + '" />' +
            '<input type="hidden" class="song-audio-id" value="' + (audioId || '') + '" />' +
            '</div>');
        $songsList.append($row);
        if (audioId && typeof wp !== 'undefined' && wp.media && wp.media.attachment) {
            var att = wp.media.attachment(audioId);
            att.fetch().then(function() {
                var d = att.toJSON();
                if (d.url) {
                    $row.find('.song-audio-preview').html(
                        '<p style="margin:0 0 6px;"><strong>Selected:</strong> ' + escapeHtml(d.title || d.filename) + '</p>' +
                        '<audio controls style="width:100%;max-width:400px;"><source src="' + escapeHtml(d.url) + '"></audio>'
                    );
                }
            });
        }
    }

    function initSortable() {
        if ($.fn.sortable) {
            $songsList.sortable({
                handle: '.dashicons-menu, .setlist-song-row',
                axis: 'y',
                cursor: 'move',
                opacity: 0.6
            });
        }
    }

    $('#standalone-add-song-btn').on('click', function() {
        appendSongRow(null);
        initSortable();
    });

    $(document).on('click', '.delete-standalone-song-btn', function() {
        var $row = $(this).closest('.setlist-song-row');
        var songId = $row.find('.song-id').val();
        var isNew = !songId || String(songId).indexOf('new-') === 0;
        if (!isNew) {
            if (!confirm('Delete this song?')) return;
            $.ajax({
                url: config.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'ibl_tour_manager_delete_setlist_song',
                    id: songId,
                    nonce: config.nonce
                },
                dataType: 'json',
                success: function(res) {
                    if (res.success) $row.remove();
                    else alert(res.data && res.data.message ? res.data.message : 'Failed to delete song.');
                },
                error: function() { alert('Error deleting song.'); }
            });
        } else {
            $row.remove();
        }
    });

    // Full setlist audio
    function initMediaFrame() {
        if (setlistMediaFrame) return;
        setlistMediaFrame = wp.media({
            title: 'Select Audio File',
            button: { text: 'Use this audio file' },
            library: { type: 'audio' },
            multiple: false
        });
        setlistMediaFrame.on('select', function() {
            var attachment = setlistMediaFrame.state().get('selection').first().toJSON();
            var audioId = attachment.id;
            if (currentSetlistAudioType === 'full') {
                $fullAudioId.val(audioId);
                $('#standalone-setlist-audio-preview').html(
                    '<p><strong>Selected:</strong> ' + escapeHtml(attachment.title || attachment.filename) + '</p>' +
                    (attachment.url ? '<audio controls style="width:100%;max-width:400px;"><source src="' + escapeHtml(attachment.url) + '"></audio>' : '')
                );
                $('#standalone-setlist-audio-upload-btn').text('Change Audio File');
                $('#standalone-setlist-audio-remove-btn').show();
            } else if (currentSetlistAudioType && currentSetlistAudioRow && currentSetlistAudioRow.length) {
                var $row = currentSetlistAudioRow;
                $row.find('.song-audio-id').val(audioId);
                $row.find('.song-audio-preview').html(
                    '<p style="margin:0 0 6px;"><strong>Selected:</strong> ' + escapeHtml(attachment.title || attachment.filename) + '</p>' +
                    (attachment.url ? '<audio controls style="width:100%;max-width:400px;"><source src="' + escapeHtml(attachment.url) + '"></audio>' : '')
                );
                $row.find('.song-audio-upload-btn').text('Change');
                $row.find('.song-audio-remove-btn').show();
            }
        });
    }

    $('#standalone-setlist-audio-upload-btn').on('click', function(e) {
        e.preventDefault();
        if (typeof wp === 'undefined' || !wp.media) return;
        initMediaFrame();
        currentSetlistAudioType = 'full';
        setlistMediaFrame.open();
    });

    $('#standalone-setlist-audio-remove-btn').on('click', function() {
        $fullAudioId.val('');
        $('#standalone-setlist-audio-preview').empty();
        $('#standalone-setlist-audio-upload-btn').text('Select Audio File');
        $(this).hide();
    });

    $(document).on('click', '#standalone-setlist-songs-list .song-audio-upload-btn', function(e) {
        e.preventDefault();
        if (typeof wp === 'undefined' || !wp.media) return;
        initMediaFrame();
        currentSetlistAudioRow = $(this).closest('.setlist-song-row');
        currentSetlistAudioType = currentSetlistAudioRow.find('.song-id').val();
        setlistMediaFrame.open();
    });

    $(document).on('click', '#standalone-setlist-songs-list .song-audio-remove-btn', function() {
        var $row = $(this).closest('.setlist-song-row');
        $row.find('.song-audio-id').val('');
        $row.find('.song-audio-preview').empty();
        $row.find('.song-audio-upload-btn').text('Audio');
        $(this).hide();
    });

    function saveSetlist() {
        var id = parseInt($setlistId.val(), 10) || 0;
        var name = $setlistName.val().trim();
        var notes = $setlistNotes.val().trim();
        var fullAudioId = $fullAudioId.val().trim() || '';

        $.ajax({
            url: config.ajaxUrl,
            type: 'POST',
            data: {
                action: 'ibl_tour_manager_save_standalone_setlist',
                nonce: config.nonce,
                id: id,
                name: name,
                notes: notes,
                full_setlist_audio_id: fullAudioId ? fullAudioId : ''
            },
            dataType: 'json',
            success: function(response) {
                if (!response.success) {
                    alert(response.data && response.data.message ? response.data.message : 'Failed to save setlist.');
                    return;
                }
                var setlistId = response.data && response.data.setlist_id ? response.data.setlist_id : id;
                if (!setlistId) {
                    window.location.reload();
                    return;
                }
                saveSongsThenReload(setlistId);
            },
            error: function(xhr) {
                var msg = 'Failed to save setlist.';
                if (xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) {
                    msg = xhr.responseJSON.data.message;
                }
                alert(msg);
            }
        });
    }

    function saveSongsThenReload(setlistId) {
        var rows = $songsList.find('.setlist-song-row');
        var rowsToSave = [];
        rows.each(function(idx) {
            var $row = $(this);
            var songName = $row.find('.song-name').val().trim();
            if (!songName) return;
            rowsToSave.push({
                index: idx,
                $row: $row,
                songId: $row.find('.song-id').val(),
                songName: songName,
                notes: $row.find('.song-notes').val().trim(),
                audioId: $row.find('.song-audio-id').val().trim(),
                bpm: $row.find('.song-bpm').val(),
                songKey: $row.find('.song-key').val()
            });
        });
        if (rowsToSave.length === 0) {
            window.location.reload();
            return;
        }
        var songIdsInOrder = [];
        var idx = 0;
        function saveNext() {
            if (idx >= rowsToSave.length) {
                reorderThenReload(setlistId, songIdsInOrder);
                return;
            }
            var item = rowsToSave[idx];
            var data = {
                action: 'ibl_tour_manager_save_setlist_song',
                nonce: config.nonce,
                setlist_id: setlistId,
                song_name: item.songName,
                song_order: idx,
                notes: item.notes
            };
            if (item.audioId) data.audio_file_id = item.audioId;
            if (item.bpm) data.bpm = item.bpm;
            if (item.songKey) data.song_key = item.songKey;
            if (item.songId && String(item.songId).indexOf('new-') !== 0) data.id = item.songId;
            $.ajax({
                url: config.ajaxUrl,
                type: 'POST',
                data: data,
                dataType: 'json',
                success: function(res) {
                    if (res.success && res.data && res.data.song_id) {
                        songIdsInOrder.push({ id: res.data.song_id, order: idx });
                    }
                    idx++;
                    saveNext();
                },
                error: function() {
                    idx++;
                    saveNext();
                }
            });
        }
        saveNext();
    }

    function reorderThenReload(setlistId, songIdsInOrder) {
        if (songIdsInOrder.length === 0) {
            window.location.reload();
            return;
        }
        var orders = songIdsInOrder.map(function(o) { return { id: String(o.id), order: o.order }; });
        $.ajax({
            url: config.ajaxUrl,
            type: 'POST',
            data: {
                action: 'ibl_tour_manager_reorder_setlist_songs',
                nonce: config.nonce,
                setlist_id: setlistId,
                orders: orders
            },
            dataType: 'json',
            complete: function() {
                window.location.reload();
            }
        });
    }

    function archiveSetlist(id) {
        $.post(config.ajaxUrl, {
            action: 'ibl_tour_manager_archive_setlist',
            id: id,
            nonce: config.nonce
        }, function(res) {
            if (res && res.success) window.location.reload();
            else alert(res && res.data && res.data.message ? res.data.message : 'Failed to archive.');
        }, 'json').fail(function() { alert('Error. Please try again.'); });
    }

    function restoreSetlist(id) {
        $.post(config.ajaxUrl, {
            action: 'ibl_tour_manager_unarchive_setlist',
            id: id,
            nonce: config.nonce
        }, function(res) {
            if (res && res.success) window.location.reload();
            else alert(res && res.data && res.data.message ? res.data.message : 'Failed to restore.');
        }, 'json').fail(function() { alert('Error. Please try again.'); });
    }

    function deleteSetlist(id) {
        $.post(config.ajaxUrl, {
            action: 'ibl_tour_manager_delete_standalone_setlist',
            id: id,
            nonce: config.nonce
        }, function(res) {
            if (res && res.success) window.location.reload();
            else alert(res && res.data && res.data.message ? res.data.message : 'Failed to delete.');
        }, 'json').fail(function() { alert('Error. Please try again.'); });
    }

    }); // end document.ready

})(jQuery);
