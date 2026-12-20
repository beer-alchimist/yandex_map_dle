import { loadApi } from '../events/api.js';

export async function renderMap(el, payload) {

    const ym = await loadApi(payload.key);

    for (const href of payload.assets || []) {

        const exists = Array.from(
            document.querySelectorAll('link')
        ).some(x => x.getAttribute('href') === href);

        if (!exists) {

            const l = document.createElement('link');

            l.rel = 'stylesheet';
            l.href = href;

            document.head.append(l);
        }
    }

    const map = new ym.Map(el, {
        center: payload.options.center,
        zoom: payload.options.zoom,
        controls: [
            'zoomControl',
            'fullscreenControl'
        ]
    });

    map.behaviors.disable('scrollZoom');

    const layout = ym.templateLayoutFactory.createClass(
        '{{ properties.markerHtml|raw }}'
    );

    for (const point of payload.points) {

        const mark = new ym.Placemark(
            point.coordinates,
            {
                markerHtml: point.marker,
                balloonContent: point.balloon
            },
            {
                iconLayout: layout,

                iconShape: {
                    type: 'Rectangle',
                    coordinates: [
                        [-22, -50],
                        [22, 0]
                    ]
                },

                hideIconOnBalloonOpen: false
            }
        );

        map.geoObjects.add(mark);
    }

    if (payload.points.length > 1) {

        map.setBounds(map.geoObjects.getBounds(), {
            checkZoomRange: true,
            zoomMargin: 45
        });

    } else if (payload.points.length === 1) {

        map.setCenter(payload.points[0].coordinates);
    }

    return map;
}