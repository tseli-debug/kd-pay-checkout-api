(function () {
    var settings = window.wc.wcSettings.getSetting('kd_pay_data', {});
    var registry = window.wc.wcBlocksRegistry;
    var createElement = window.wp.element.createElement;
    var decodeEntities = window.wp.htmlEntities.decodeEntities;
    var label = decodeEntities(settings.title || 'KD Pay');
    var description = decodeEntities(settings.description || '');

    var Content = function () {
        return createElement('div', null, description);
    };

    registry.registerPaymentMethod({
        name: 'kd_pay',
        paymentMethodId: 'kd_pay',
        label: createElement('span', null, label),
        content: createElement(Content, null),
        edit: createElement(Content, null),
        canMakePayment: function () {
            return true;
        },
        ariaLabel: label,
        supports: {
            features: settings.supports || ['products']
        }
    });
}());
