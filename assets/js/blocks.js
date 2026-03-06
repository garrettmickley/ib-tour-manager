(function(blocks, element, editor, components, i18n) {
    'use strict';
    
    var el = element.createElement;
    var registerBlockType = blocks.registerBlockType;
    var InspectorControls = editor.InspectorControls;
    var SelectControl = components.SelectControl;
    var TextControl = components.TextControl;
    var PanelBody = components.PanelBody;
    var __ = i18n.__;
    
    var tours = iblTourManagerBlocks.tours || [];
    var tourOptions = [{ label: __('Select a tour...', 'ibl-tour-manager'), value: 0 }];
    
    tours.forEach(function(tour) {
        tourOptions.push({ label: tour.tour_name, value: tour.id });
    });
    
    // Band View Block
    registerBlockType('ibl-tour-manager/internal', {
        title: __('IB Tour Manager (Band View)', 'ibl-tour-manager'),
        icon: 'location-alt',
        category: 'widgets',
        attributes: {
            tourId: {
                type: 'number',
                default: 0
            },
            height: {
                type: 'string',
                default: '420px'
            },
            width: {
                type: 'string',
                default: ''
            }
        },
        edit: function(props) {
            var attributes = props.attributes;
            var setAttributes = props.setAttributes;
            
            return [
                el(InspectorControls, {},
                    el(PanelBody, { title: __('Tour Settings', 'ibl-tour-manager') },
                        el(SelectControl, {
                            label: __('Select Tour', 'ibl-tour-manager'),
                            value: attributes.tourId,
                            options: tourOptions,
                            onChange: function(value) {
                                setAttributes({ tourId: parseInt(value) });
                            }
                        }),
                        el(TextControl, {
                            label: __('Map Height', 'ibl-tour-manager'),
                            value: attributes.height,
                            onChange: function(value) {
                                setAttributes({ height: value });
                            }
                        }),
                        el(TextControl, {
                            label: __('Map Width', 'ibl-tour-manager'),
                            value: attributes.width,
                            placeholder: __('e.g. 800px or 100%', 'ibl-tour-manager'),
                            onChange: function(value) {
                                setAttributes({ width: value });
                            }
                        })
                    )
                ),
                el('div', { className: 'ibl-tour-manager-block-preview' },
                    el('p', { className: 'ibl-tour-manager-block-preview-title' }, __('IB Tour Manager (Band View)', 'ibl-tour-manager')),
                    el('p', { className: 'ibl-tour-manager-block-preview-meta' },
                        attributes.tourId > 0 
                            ? __('Tour ID: ' + attributes.tourId, 'ibl-tour-manager')
                            : __('Please select a tour', 'ibl-tour-manager')
                    )
                )
            ];
        },
        save: function() {
            return null; // Server-side rendering
        }
    });
    
    // Fan View Block
    registerBlockType('ibl-tour-manager/public', {
        title: __('IB Tour Manager (Fan View)', 'ibl-tour-manager'),
        icon: 'location-alt',
        category: 'widgets',
        attributes: {
            tourId: {
                type: 'number',
                default: 0
            },
            height: {
                type: 'string',
                default: '420px'
            },
            width: {
                type: 'string',
                default: ''
            }
        },
        edit: function(props) {
            var attributes = props.attributes;
            var setAttributes = props.setAttributes;
            
            return [
                el(InspectorControls, {},
                    el(PanelBody, { title: __('Tour Settings', 'ibl-tour-manager') },
                        el(SelectControl, {
                            label: __('Select Tour', 'ibl-tour-manager'),
                            value: attributes.tourId,
                            options: tourOptions,
                            onChange: function(value) {
                                setAttributes({ tourId: parseInt(value) });
                            }
                        }),
                        el(TextControl, {
                            label: __('Map Height', 'ibl-tour-manager'),
                            value: attributes.height,
                            onChange: function(value) {
                                setAttributes({ height: value });
                            }
                        }),
                        el(TextControl, {
                            label: __('Map Width', 'ibl-tour-manager'),
                            value: attributes.width,
                            placeholder: __('e.g. 800px or 100%', 'ibl-tour-manager'),
                            onChange: function(value) {
                                setAttributes({ width: value });
                            }
                        })
                    )
                ),
                el('div', { className: 'ibl-tour-manager-block-preview' },
                    el('p', { className: 'ibl-tour-manager-block-preview-title' }, __('IB Tour Manager (Fan View)', 'ibl-tour-manager')),
                    el('p', { className: 'ibl-tour-manager-block-preview-meta' },
                        attributes.tourId > 0 
                            ? __('Tour ID: ' + attributes.tourId, 'ibl-tour-manager')
                            : __('Please select a tour', 'ibl-tour-manager')
                    )
                )
            ];
        },
        save: function() {
            return null; // Server-side rendering
        }
    });
    
    if (iblTourManagerBlocks.enableSetlistsEmbed) {
        // Setlists Block
        registerBlockType('ibl-tour-manager/setlists', {
            title: __('IB Tour Manager (Setlist)', 'ibl-tour-manager'),
            icon: 'location-alt',
            category: 'widgets',
            attributes: {
                tourId: {
                    type: 'number',
                    default: 0
                }
            },
            edit: function(props) {
                var attributes = props.attributes;
                var setAttributes = props.setAttributes;
                
                return [
                    el(InspectorControls, {},
                        el(PanelBody, { title: __('Tour Settings', 'ibl-tour-manager') },
                            el(SelectControl, {
                                label: __('Select Tour', 'ibl-tour-manager'),
                                value: attributes.tourId,
                                options: tourOptions,
                                onChange: function(value) {
                                    setAttributes({ tourId: parseInt(value) });
                                }
                            })
                        )
                    ),
                    el('div', { className: 'ibl-tour-manager-block-preview' },
                        el('p', { className: 'ibl-tour-manager-block-preview-title' }, __('IB Tour Manager (Setlist)', 'ibl-tour-manager')),
                        el('p', { className: 'ibl-tour-manager-block-preview-meta' },
                            attributes.tourId > 0 
                                ? __('Tour ID: ' + attributes.tourId, 'ibl-tour-manager')
                                : __('Please select a tour', 'ibl-tour-manager')
                        )
                    )
                ];
            },
            save: function() {
                return null; // Server-side rendering
            }
        });
    }
    
})(
    window.wp.blocks,
    window.wp.element,
    window.wp.blockEditor || window.wp.editor,
    window.wp.components,
    window.wp.i18n
);
