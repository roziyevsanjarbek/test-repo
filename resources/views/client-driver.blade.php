<!DOCTYPE html>
<html lang="uz">
<head>
    <meta charset="UTF-8">
    <title>Driver Map</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <style>
        html, body {
            height: 100%;
            margin: 0;
        }
        #map {
            width: 100%;
            height: 100%;
        }
    </style>
</head>
<body>

<div id="map"></div>

<script>
    let map;

    // 🔹 Markerlar
    let driverMarker = null;
    let startMarker = null;
    let endMarker = null;
    let currentDriverId = null;


    let intervalId = null;

    // 🔹 URL dan ID larni olish
    const pathParts = window.location.pathname.split('/');
    const token = pathParts[2]; // driver id
    // const clientId = pathParts[4]; // client id (hozir ishlatilmayapti)
    // const orderId  = pathParts[6]; // order id
    // const source   = pathParts[8]; // source

    
    function fetchOrder(token) {
        fetch(`/api/order-info/${token}`)
            .then(res => res.json())
            .then(response => {
                if (!response.success || !response.success) return;

                const order = response.data;
                const orderId = order.order_id;
                currentDriverId = order.driver_id;
                const clientId = order.client_id;
                const source = order.source;
                 fetchOrderLocation(orderId, source);
                fetchDriver(currentDriverId);
                console.log(order)
            })
            .catch(err => console.error('Driver error:', err));
    }
        fetchOrder(token);

    
    // 🔹 Toshkent markazi
    const center = { lat: 41.2995, lng: 69.2401 };

    function initMap() {
        map = new google.maps.Map(document.getElementById("map"), {
            center: center,
            zoom: 13
        });

        // 📍 Start / End bitta marta
    

        // 🚚 Driver harakatlanadi

                intervalId = setInterval(() => {
            if (currentDriverId) {
                fetchDriver(currentDriverId);
            }
        }, 5000);

    }

    // 🚚 Driver location
    function fetchDriver(driverId) {
        fetch(`/api/driver-location/${driverId}`)
            .then(res => res.json())
            .then(response => {
                if (!response.status || !response.data) return;

                const driver = response.data;
                console.log(driver)

                const position = {
                    lat: parseFloat(driver.latitude),
                    lng: parseFloat(driver.longitude)
                };

                if (!driverMarker) {
                    // 🔹 Birinchi marta yaratish
                    driverMarker = new google.maps.Marker({
                        position: position,
                        map: map,
                        icon: {
                            url: '/lorry_5695176.png',
                            scaledSize: new google.maps.Size(60, 60)
                        }
                    });
                } else {
                    // 🔹 Keyingi safar joyini o‘zgartirish
                    driverMarker.setPosition(position);
                }

                // Map markazni driverga olib borish
                map.setCenter(position);
            })
            .catch(err => console.error('Driver error:', err));
    }

    // 📍 Order start / end location
    function fetchOrderLocation(orderId, source) {
        fetch(`/api/order-location/${orderId}/${source}`)
            .then(res => res.json())
            .then(response => {
                if (!response.success || !response.data) return;

                const data = response.data[0];

                const start = data.location_of_departure.split(' ');
                const end   = data.location_of_destination.split(' ');

                const startPosition = {
                    lat: parseFloat(start[0]),
                    lng: parseFloat(start[1])
                };

                const endPosition = {
                    lat: parseFloat(end[0]),
                    lng: parseFloat(end[1])
                };

                // 🔹 Start marker
                startMarker = new google.maps.Marker({
                    position: startPosition,
                    map: map,
                    icon: {
                        url: '/start.png',
                        scaledSize: new google.maps.Size(40, 40)
                    }
                });

                // 🔹 End marker
                endMarker = new google.maps.Marker({
                    position: endPosition,
                    map: map,
                    icon: {
                        url: '/end.png',
                        scaledSize: new google.maps.Size(40, 40)
                    }
                });
            })
            .catch(err => console.error('Order error:', err));
    }

    // 🔚 Sahifadan chiqilganda intervalni to‘xtatish
    window.addEventListener('beforeunload', () => {
        if (intervalId) clearInterval(intervalId);
    });
</script>

<script
    src="https://maps.googleapis.com/maps/api/js?key=AIzaSyB5WEt1_swmYyucCYcxq7j4eeRbZdYrKJs&callback=initMap"
    async defer>
</script>

</body>
</html>
