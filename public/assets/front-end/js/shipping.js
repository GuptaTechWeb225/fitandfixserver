"use strict";

$(document).ready(function () {
    let activeId = $('.select_shipping_address.active').attr('id');
    if (activeId) {
        let shipping_value = $('.selected_' + activeId).val();
        shipping_method_select(shipping_value)
    }

    let billingsActiveId = $('.select_billing_address.active').attr('id');
    if (billingsActiveId) {
        let billing_value = $('.selected_' + billingsActiveId).val();
        billing_method_select(billing_value)
    }

    try {
        initializePhoneInput(".phone-input-with-country-picker-3", ".country-picker-phone-number-3");
    } catch (error) { }

    try {
        initializePhoneInput(".phone-input-with-country-picker-2", ".country-picker-phone-number-2");
    } catch (error) { }
})

let messageUpdateThisAddress = $('#message-update-this-address').data('text');
const addressItems = document.querySelectorAll('.select_shipping_address');
addressItems.forEach(item => {
    item.addEventListener('click', function () {
        const selectedAddressId = item.id;
        let shipping_value = $('.selected_' + selectedAddressId).val();
        $('.select_shipping_address').removeClass('active');
        $('#' + selectedAddressId).addClass('active')
        shipping_method_select(shipping_value)
    });
});

function shipping_method_select(get_value) {
    let shipping_method_id = $('.select_shipping_address.active input[name="shipping_method_id"]').val();
    let shipping_value = JSON.parse(get_value);
    console.log("Shipping value:", shipping_value);

    $('#name').val(shipping_value.contact_person_name);
    $('#phone').val(shipping_value.phone);
    $('#address').val(shipping_value.address);
    $('#zip').val(shipping_value.zip);
    $('#address_type').val(shipping_value.address_type);

    let countryCode = '';
    $('#country option').each(function () {
        if ($(this).text().trim().toLowerCase() === shipping_value.country.trim().toLowerCase()) {
            $(this).prop('selected', true);
            countryCode = $(this).val();
        }
    });

    $.get(getStatesURL, {
        country: countryCode
    }).done(function (states) {
        $('#state_id').empty().append('<option value="">Select State</option>');
        $('#city_id').empty().append('<option value="">Select City</option>');
        $('#area').empty().append('<option value="">Select Area</option>');

        let selectedStateId = '';
        $.each(states, function (key, state) {
            let isMatch = state.name.trim().toLowerCase() === shipping_value.state.trim().toLowerCase();
            if (isMatch) selectedStateId = state.id;

            $('#state_id').append(`<option value="${state.id}" data-name="${state.name}" ${isMatch ? 'selected' : ''}>${state.name}</option>`);
        });

        $('#state_name').val(shipping_value.state);
        $.get(getCitiesURL, {
            state_id: selectedStateId
        }).done(function (cities) {
            $('#city_id').empty().append('<option value="">Select City</option>');
            $('#area').empty().append('<option value="">Select Area</option>');

            let selectedCityId = '';
            $.each(cities, function (key, city) {
                let isMatch = city.name.trim().toLowerCase() === shipping_value.city.trim().toLowerCase();
                if (isMatch) selectedCityId = city.id;

                $('#city_id').append(`<option value="${city.id}" data-name="${city.name}" ${isMatch ? 'selected' : ''}>${city.name}</option>`);
            });

            $('#city_name').val(shipping_value.city);
            $.get(getAreasURL, {
                city_id: selectedCityId
            }).done(function (areas) {
                $('#area').empty().append('<option value="">Select Area</option>');
                $.each(areas, function (key, area) {
                    let isMatch = area.trim().toLowerCase() === shipping_value.area.trim().toLowerCase();
                    $('#area').append(`<option value="${area}" ${isMatch ? 'selected' : ''}>${area}</option>`);
                });
                $('#area').trigger('change');

            });
        });
    });
    let update_address = `
        <input type="hidden" name="shipping_method_id" id="shipping_method_id" value="${shipping_method_id}">
        <input type="checkbox" name="update_address" id="update_address"> ${messageUpdateThisAddress}`;
    $('#save_address_label').html(update_address);
}

$.ajaxSetup({
    headers: {
        'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
    }
});

$(document).on('change', '#area', function () {
    let selectedOption = $(this).find('option:selected');
    let areaName = selectedOption.val();

    $.post(updateShippingCostRoute, {
        area_name: areaName,
    }).done(function (res) {
        if (res.shipping_cost !== undefined) {
            $('#cart-summary').load(location.href + ' #cart-summary > *');

        }
    }).fail(function (xhr) {
    });
});



const addressItemsBilling = document.querySelectorAll('.select_billing_address');
addressItemsBilling.forEach(item => {
    item.addEventListener('click', function () {
        const selectedBillingAddressId = item.id;
        let billing_value = $('.selected_' + selectedBillingAddressId).val();
        $('.select_billing_address').removeClass('active');
        $('#' + selectedBillingAddressId).addClass('active')
        billing_method_select(billing_value);
        console.log(billing_value)
    });
});


function billing_method_select(get_billing_value) {
    let billing_value = JSON.parse(get_billing_value);
    let billing_method_id = $('.select_billing_address.active input[name="billing_method_id"]').val();

    $('#billing_contact_person_name').val(billing_value.contact_person_name);
    $('#billing_phone').val(billing_value.phone);
    $('#billing_address').val(billing_value.address);
    $('#billing_zip').val(billing_value.zip);
    $('#billing_address_type').val(billing_value.address_type);

    let countryCode = '';
    $('#billing_country option').each(function () {
        if ($(this).text().trim().toLowerCase() === billing_value.country.trim().toLowerCase()) {
            $(this).prop('selected', true);
            countryCode = $(this).val();
        }
    });

    $.get(getStatesURL, {
        country: countryCode
    }).done(function (states) {
        $('#billing_state_id').empty().append('<option value="">Select State</option>');
        $('#billing_city_id').empty().append('<option value="">Select City</option>');
        $('#billing_area').empty().append('<option value="">Select Area</option>');

        let selectedStateId = '';
        $.each(states, function (key, state) {
            let isMatch = state.name.trim().toLowerCase() === billing_value.state.trim().toLowerCase();
            if (isMatch) selectedStateId = state.id;

            $('#billing_state_id').append(`<option value="${state.id}" data-name="${state.name}" ${isMatch ? 'selected' : ''}>${state.name}</option>`);
        });

        $('#billing_state_name').val(billing_value.state);

        $.get(getCitiesURL, {
            state_id: selectedStateId
        }).done(function (cities) {
            $('#billing_city_id').empty().append('<option value="">Select City</option>');
            $('#billing_area').empty().append('<option value="">Select Area</option>');

            let selectedCityId = '';
            $.each(cities, function (key, city) {
                let isMatch = city.name.trim().toLowerCase() === billing_value.city.trim().toLowerCase();
                if (isMatch) selectedCityId = city.id;

                $('#billing_city_id').append(`<option value="${city.id}" data-name="${city.name}" ${isMatch ? 'selected' : ''}>${city.name}</option>`);
            });

            $('#billing_city_name').val(billing_value.city);

            $.get(getBillingAreasURL, {
                city_id: selectedCityId
            }).done(function (areas) {
                $('#billing_area').empty().append('<option value="">Select Area</option>');
                $.each(areas, function (key, area) {
                    let isMatch = area.trim().toLowerCase() === billing_value.area.trim().toLowerCase();
                    $('#billing_area').append(`<option value="${area}" ${isMatch ? 'selected' : ''}>${area}</option>`);
                });
            });
        });
    });

    let update_address_billing = `
        <input type="hidden" name="billing_method_id" id="billing_method_id" value="${billing_method_id}">
        <input type="checkbox" name="update_billing_address" id="update_billing_address"> ${messageUpdateThisAddress}`;
    $('#save-billing-address-label').html(update_address_billing);
}


$('.add-another-address').on('click', function () {
    $('#sh-0').prop('checked', true);
    $("#collapseThree").collapse();
})

let defaultLatitudeAddressValue = $('#default-latitude-address').data('value');
let defaultLongitudeAddressValue = $('#default-longitude-address').data('value');

async function initAutocomplete() {

    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(
            function (position) {
                defaultLatitudeAddressValue = position.coords.latitude;
                defaultLongitudeAddressValue = position.coords.longitude;

                updateMapAndMarker(defaultLatitudeAddressValue, defaultLongitudeAddressValue);
            },
            function (error) {
                console.error("Error getting geolocation: ", error.message);
                defaultLatitudeAddressValue = 26.774645719165914;
                defaultLongitudeAddressValue = 29.311165295285434;
                updateMapAndMarker(defaultLatitudeAddressValue, defaultLongitudeAddressValue);
            }
        );
    }

    function updateMapAndMarker(latitude, longitude) {
        const myLatLng = { lat: latitude, lng: longitude };

        const map = new google.maps.Map(document.getElementById("location_map_canvas"), {
            center: myLatLng,
            zoom: 4,
            mapId: "roadmap",
        });

        const marker = new google.maps.Marker({
            position: myLatLng,
            map: map,
            draggable: true,
        });

        const geocoder = new google.maps.Geocoder();

        // Fetch the area based on latitude and longitude
        fetchArea(latitude, longitude);

        // Reverse geocode to get the address
        geocoder.geocode({ location: myLatLng }, function (results, status) {
            if (status === "OK") {
                if (results[0]) {
                    document.getElementById("address").value = results[0].formatted_address;
                    document.getElementById("latitude").value = latitude;
                    document.getElementById("longitude").value = longitude;
                    fetchArea(latitude, longitude);
                } else {
                    console.error("No results found");
                }
            } else {
                console.error("Geocoder failed due to: " + status);
            }
        });

        // Update marker and address on map click
        map.addListener("click", function (mapsMouseEvent) {
            const clickedLatLng = mapsMouseEvent.latLng;
            marker.setPosition(clickedLatLng);
            map.panTo(clickedLatLng);

            const lat = clickedLatLng.lat();
            const lng = clickedLatLng.lng();

            document.getElementById("latitude").value = lat;
            document.getElementById("longitude").value = lng;
            fetchArea(lat, lng);

            geocoder.geocode({ location: clickedLatLng }, function (results, status) {
                if (status === "OK") {
                    if (results[0]) {
                        document.getElementById("address").value = results[0].formatted_address;
                    }
                } else {
                    console.error("Geocoder failed due to: " + status);
                }
            });
        });
    }

    // Initialize the search box
    const input = document.getElementById("pac-input");
    const searchBox = new google.maps.places.SearchBox(input);
    // map.controls[google.maps.ControlPosition.TOP_CENTER].push(input);

    // Bias the SearchBox results towards the current map's viewport
    map.addListener("bounds_changed", () => {
        searchBox.setBounds(map.getBounds());
    });

    let markers = [];

    // Listen for the event when the user selects a place
    searchBox.addListener("places_changed", () => {
        const places = searchBox.getPlaces();

        if (places.length === 0) {
            return;
        }

        // Clear out the old markers
        markers.forEach((marker) => marker.setMap(null));
        markers = [];

        const bounds = new google.maps.LatLngBounds();

        places.forEach((place) => {
            if (!place.geometry || !place.geometry.location) {
                console.error("Returned place contains no geometry");
                return;
            }

            // Create a marker for each place
            const placeMarker = new google.maps.Marker({
                map: map,
                title: place.name,
                position: place.geometry.location,
            });

            // Update address fields when clicking on the marker
            google.maps.event.addListener(placeMarker, "click", function () {
                const lat = place.geometry.location.lat();
                const lng = place.geometry.location.lng();

                document.getElementById("latitude").value = lat;
                document.getElementById("longitude").value = lng;
                document.getElementById("address").value = place.formatted_address || place.name;
                fetchArea(lat, lng);
            });

            markers.push(placeMarker);

            if (place.geometry.viewport) {
                bounds.union(place.geometry.viewport);
            } else {
                bounds.extend(place.geometry.location);
            }
        });
        map.fitBounds(bounds);
    });
}

async function fetchArea(latitude, longitude) {
    // Perform an AJAX request to fetch branch data for the product
    const pickupBranchSelect = document.getElementById('pickup_branch_id');
    const nearestBranchAddress = document.getElementById('nearest_branch_textarea');
    $.ajax({
        url: $("#route-fetch-area-branch").data("url"), // Update with your route name
        method: "GET",
        data: { latitude: latitude, longitude: longitude },
        beforeSend: function () {
            $("#loading").fadeIn();
        },
        success: function (response) {
            $('#nearest_branch').val(response.branch[0].id)
            pickupBranchSelect.value = response.branch[0].id;
            nearestBranchAddress.value = `${response.branch[0].address}`;
            // console.log(response.branch[0].id);
        },
        complete: function () {
            $("#loading").fadeOut();
        },
        error: function () {
            $("#loading").fadeOut();
            // toastr.error("Failed to fetch branches. Please try again.");
        }
    });
}

$(document).on("keydown", "input", function (e) {
    if (e.which == 13) e.preventDefault();
})

async function initAutocompleteBilling() {
    var myLatLng = {
        lat: defaultLatitudeAddressValue,
        lng: defaultLongitudeAddressValue
    };
    const { Map } = await google.maps.importLibrary("maps");
    const { AdvancedMarkerElement } = await google.maps.importLibrary("marker");
    const map = new google.maps.Map(document.getElementById("location_map_canvas_billing"), {
        center: {
            lat: defaultLatitudeAddressValue,
            lng: defaultLongitudeAddressValue
        },
        zoom: 4,
        mapId: "roadmap",
    });

    var marker = new AdvancedMarkerElement({
        map,
        position: myLatLng,
    });

    marker.setMap(map);
    var geocoder = geocoder = new google.maps.Geocoder();
    google.maps.event.addListener(map, 'click', function (mapsMouseEvent) {
        var coordinates = JSON.stringify(mapsMouseEvent.latLng.toJSON(), null, 2);
        coordinates = JSON.parse(coordinates);
        var latlng = new google.maps.LatLng(coordinates['lat'], coordinates['lng']);
        marker.position = { lat: coordinates['lat'], lng: coordinates['lng'] };
        map.panTo(latlng);

        document.getElementById('billing_latitude').value = coordinates['lat'];
        document.getElementById('billing_longitude').value = coordinates['lng'];

        geocoder.geocode({ 'latLng': latlng }, function (results, status) {
            if (status == google.maps.GeocoderStatus.OK) {
                if (results[1]) {
                    document.getElementById('billing_address').value = results[1].formatted_address;

                    let systemCountryRestrictStatus = $('#system-country-restrict-status').data('value');
                    if (systemCountryRestrictStatus) {
                        const countryObject = findCountryObject(results[1].address_components);
                        deliveryRestrictedCountriesCheck(countryObject.long_name, '.location-map-billing-canvas-area', '#billing_address')
                    }
                }
            }
        });
    });


    const input = document.getElementById("pac-input-billing");
    const searchBox = new google.maps.places.SearchBox(input);
    map.controls[google.maps.ControlPosition.TOP_CENTER].push(input);

    map.addListener("bounds_changed", () => {
        searchBox.setBounds(map.getBounds());
    });
    let markers = [];

    searchBox.addListener("places_changed", () => {
        const places = searchBox.getPlaces();

        if (places.length == 0) {
            return;
        }

        markers.forEach((marker) => {
            marker.setMap(null);
        });
        markers = [];

        const bounds = new google.maps.LatLngBounds();
        places.forEach((place) => {
            if (!place.geometry || !place.geometry.location) {
                console.log("Returned place contains no geometry");
                return;
            }
            var mrkr = new AdvancedMarkerElement({
                map,
                title: place.name,
                position: place.geometry.location,
            });

            google.maps.event.addListener(mrkr, "click", function (event) {
                document.getElementById('billing_latitude').value = this.position.lat();
                document.getElementById('billing_longitude').value = this.position.lng();

            });

            markers.push(mrkr);

            if (place.geometry.viewport) {

                bounds.union(place.geometry.viewport);
            } else {
                bounds.extend(place.geometry.location);
            }
        });
        map.fitBounds(bounds);
    });
}

$(document).on("keydown", "input", function (e) {
    if (e.which == 13) e.preventDefault();
});

function checkoutFromShipping() {
    let physical_product = $('#physical_product').val();
    let billing_address_same_shipping;

    if (physical_product === 'yes') {
        let sameAsShippingCheckbox = $('#same_as_shipping_address');
        billing_address_same_shipping = sameAsShippingCheckbox ? sameAsShippingCheckbox.is(":checked") : false;

        let allAreFilled = true;
        document.getElementById("address-form").querySelectorAll("[required]").forEach(function (i) {
            if (!allAreFilled) return;
            if (!i.value) allAreFilled = false;
            if (i.type === "radio") {
                let radioValueCheck = false;
                document.getElementById("address-form").querySelectorAll(`[name=${i.name}]`).forEach(function (r) {
                    if (r.checked) radioValueCheck = true;
                });
                allAreFilled = radioValueCheck;
            }
        });

        let allAreFilled_shipping = true;

        let billingAddressForm = $('#billing-address-form');
        if (billing_address_same_shipping != true && billingAddressForm.length > 0) {

            document.getElementById("billing-address-form").querySelectorAll("[required]").forEach(function (i) {
                if (!allAreFilled_shipping) return;
                if (!i.value) allAreFilled_shipping = false;
                if (i.type === "radio") {
                    let radioValueCheck = false;
                    document.getElementById("billing-address-form").querySelectorAll(`[name=${i.name}]`).forEach(function (r) {
                        if (r.checked) radioValueCheck = true;
                    });
                    allAreFilled_shipping = radioValueCheck;
                }
            });
        }
    } else {
        billing_address_same_shipping = false;
    }

    let isCheckCreateAccount = $('#is_check_create_account');
    let customerPassword = $('#customer_password');
    let customerConfirmPassword = $('#customer_confirm_password');

    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
        }
    });
    $.post({
        url: $('#route-customer-choose-shipping-address-other').data('url'),
        data: {
            physical_product: physical_product,
            shipping: physical_product === 'yes' ? $('#address-form').serialize() : null,
            billing: $('#billing-address-form').serialize(),
            billing_addresss_same_shipping: billing_address_same_shipping,
            is_check_create_account: isCheckCreateAccount && isCheckCreateAccount.prop("checked") ? 1 : 0,
            customer_password: customerPassword ? customerPassword.val() : null,
            customer_confirm_password: customerConfirmPassword ? customerConfirmPassword.val() : null,
        },

        beforeSend: function () {
            $('#loading').show();
        },
        success: function (data) {
            // console.log(errors)
            // console.log(data.errors)
            if (data.errors) {
                for (var i = 0; i < data.errors.length; i++) {
                    toastr.error(data.errors[i].message, {
                        CloseButton: true,
                        ProgressBar: true
                    });
                }
            } else {
                location.href = $('#route-checkout-payment').data('url');
            }
        },
        complete: function () {
            $('#loading').hide();
        },
        error: function (data) {
            if (data.errors) {
                for (var i = 0; i < data.errors.length; i++) {
                    toastr.error(data.errors[i].message, {
                        CloseButton: true,
                        ProgressBar: true
                    });
                }
            } else {
                let error_msg = data.responseJSON.errors;
                console.log(data.responseJSON)
                toastr.error(error_msg, {
                    CloseButton: true,
                    ProgressBar: true
                });
            }
        }
    });
}

function mapsShopping() {
    try {
        initAutocomplete();
    } catch (error) {
    }
    try {
        initAutocompleteBilling();
    } catch (error) {
    }
}



function togglePickupBranchVisibility() {
    const selectedValue = document.querySelector('input[name="delivery_type"]:checked')?.value;

    const pickupBranchDiv = document.getElementById('deliver-pickup-branch');
    const pickupBranchAddressDiv = document.getElementById('deliver-pickup-branch-address');
    const addressAddressDiv = document.getElementById('deliver-address');
    const zipAddressDiv = document.getElementById('deliver-zip');
    const cityAddressDiv = document.getElementById('deliver-city');
    const addressType = document.getElementById('deliver-address-type');
    const deliveryAddressTypeDiv = document.getElementById('deliver-address-type-div');
    const stateAddressDiv = document.getElementById('deliver-state');
    const areaAddressDiv = document.getElementById('deliver-area');
    const cAddressDiv = document.getElementById('deliver-country');
    const locationMap = document.getElementById('location_map_canvas');
    const pickupBranchSelect = document.getElementById('pickup_branch_id');

    if (selectedValue === 'pickup') {
        pickupBranchDiv?.classList.remove('d-none');
        pickupBranchAddressDiv?.classList.remove('d-none');
        deliveryAddressTypeDiv?.classList.remove('d-none');
        addressAddressDiv?.classList.add('d-none');
        addressType?.classList.add('d-none');
        cityAddressDiv?.classList.add('d-none');
        stateAddressDiv?.classList.add('d-none');
        areaAddressDiv?.classList.add('d-none');
        cAddressDiv?.classList.add('d-none');
        locationMap?.classList.add('d-none');
    } else {
        pickupBranchDiv?.classList.add('d-none');
        pickupBranchAddressDiv?.classList.add('d-none');
        addressAddressDiv?.classList.remove('d-none');
        cityAddressDiv?.classList.remove('d-none');
        deliveryAddressTypeDiv?.classList.remove('d-none');
        stateAddressDiv?.classList.remove('d-none');
        areaAddressDiv?.classList.remove('d-none');
        cAddressDiv?.classList.remove('d-none');
        locationMap?.classList.remove('d-none');
        addressType?.classList.remove('d-none');

    }
}

$(document).on('change', 'input[name="delivery_type"]', function () {
    togglePickupBranchVisibility();
});

$(document).on('change', 'input[name="delivery_type"]', function () {
    const selectedValue = $('input[name="delivery_type"]:checked').val();

    if (selectedValue === 'pickup') {
        // Pickup selected → Set shipping cost 0
        $.post(updateShippingCostRoute, {
            area_name: null // or send a keyword like 'pickup'
        }).done(function (res) {
            $('#cart-summary').load(location.href + ' #cart-summary > *');
        });

    } else {
        $('#area').trigger('change');
    }

    // Also call visibility toggle
    togglePickupBranchVisibility();
});


$(document).ready(function () {


    $('#country').change(function () {
        let country = $(this).val();
        $.get(getStatesURL, {
            country: country
        }, function (data) {
            $('#state_id').empty().append('<option value="">Select State</option>');
            $('#city_id').empty().append('<option value="">Select City</option>');
            $('#area').empty().append('<option value="">Select Area</option>');
            $.each(data, function (key, state) {
                $('#state_id').append(
                    `<option value="${state.id}" data-name="${state.name}">${state.name}</option>`
                );
            });
        });
    });


    $('#state_id').change(function () {
        let selected = $(this).find('option:selected');
        $('#state_name').val(selected.data('name')); // 👈 update hidden input

        let state_id = $(this).val();
        $.get(getCitiesURL, {
            state_id: state_id
        }, function (data) {
            $('#city_id').empty().append('<option value="">Select City</option>');
            $('#area').empty().append('<option value="">Select Area</option>');

            $.each(data, function (key, city) {
                $('#city_id').append(
                    `<option value="${city.id}" data-name="${city.name}">${city.name}</option>`
                );
            });
        });
    });

    $('#city_id').change(function () {
        let selected = $(this).find('option:selected');
        $('#city_name').val(selected.data('name')); // 👈 update hidden input

        let city_id = $(this).val();
        $.get(getAreasURL, {
            city_id: city_id
        }, function (data) {
            $('#area').empty().append('<option value="">Select Area</option>');
            $.each(data, function (key, area) {
                $('#area').append(`<option value="${area}">${area}</option>`);
            });
        });
    });
    // --- SHIPPING ---
    $('#shipping_country').change(function () {
        let country = $(this).val();
        $.get(getStatesURL, {
            country: country
        }, function (data) {
            $('#shipping_state_id').empty().append('<option value="">Select State</option>');
            $('#shipping_city_id').empty().append('<option value="">Select City</option>');
            $('#shipping_area').empty().append('<option value="">Select Area</option>');
            $.each(data, function (key, state) {
                $('#shipping_state_id').append(`<option value="${state.id}" >${state.name}</option>`);
            });
        });
    });

    $('#shipping_state_id').change(function () {
        let state_id = $(this).val();
        $.get(getCitiesURL, {
            state_id: state_id
        }, function (data) {
            $('#shipping_city_id').empty().append('<option value="">Select City</option>');
            $('#shipping_area').empty().append('<option value="">Select Area</option>');
            $.each(data, function (key, city) {
                $('#shipping_city_id').append(`<option value="${city.id}">${city.name}</option>`);
            });
        });
    });

    $('#shipping_city_id').change(function () {
        let city_id = $(this).val();
        $.get(getAreasURL, {
            city_id: city_id
        }, function (data) {
            $('#shipping_area').empty().append('<option value="">Select Area</option>');
            $.each(data, function (key, area) {
                $('#shipping_area').append(`<option value="${area}">${area}</option>`);
            });
        });
    });

    // --- BILLING ---
    $('#billing_country').change(function () {
        let country = $(this).val();
        $.get(getStatesURL, {
            country: country
        }, function (data) {
            $('#billing_state_id').empty().append('<option value="">Select State</option>');
            $('#billing_city_id').empty().append('<option value="">Select City</option>');
            $('#billing_area').empty().append('<option value="">Select Area</option>');
            $.each(data, function (key, state) {
                $('#billing_state_id').append(`<option value="${state.id}" data-name="${state.name}">${state.name}</option>`);
            });
        });
    });

    $('#billing_state_id').change(function () {
        let selected = $(this).find('option:selected');

        $('#billing_state_name').val(selected.data('name'));
        let state_id = $(this).val();

        $.get(getCitiesURL, {
            state_id: state_id
        }, function (data) {
            $('#billing_city_id').empty().append('<option value="">Select City</option>');
            $('#billing_area').empty().append('<option value="">Select Area</option>');
            $.each(data, function (key, city) {
                $('#billing_city_id').append(`<option value="${city.id}" data-name="${city.name}">${city.name}</option>`);
            });
        });
    });

    $('#billing_city_id').change(function () {
        let selected = $(this).find('option:selected');

        $('#billing_city_name').val(selected.data('name'));
        let city_id = $(this).val();

        $.get(getBillingAreasURL, {
            city_id: city_id
        }, function (data) {
            $('#billing_area').empty().append('<option value="">Select Area</option>');
            $.each(data, function (key, area) {
                $('#billing_area').append(`<option value="${area}">${area}</option>`);
            });
        });
    });

});