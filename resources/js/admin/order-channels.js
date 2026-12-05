export const orderChannels = {
    DINE_IN: { label: 'Dine In', short: 'DI', fulfillment: 'DINE_IN', iconBg: 'bg-[#fff6f0] text-[#df5826] border border-[#ffd2b8]' },
    TAKEAWAY: { label: 'Takeaway', short: 'TA', fulfillment: 'TAKEAWAY', iconBg: 'bg-[#f3f4f6] text-[#111827] border border-[#e5e7eb]' },
    GOJEK: { label: 'Gojek', short: 'GO', fulfillment: 'DELIVERY', merchant: true, icon: 'pos-merchant-gojek.svg', iconBg: 'bg-[#00AA13] text-white' },
    SHOPEE: { label: 'Shopee', short: 'SH', fulfillment: 'DELIVERY', merchant: true, icon: 'pos-merchant-shopee.svg', iconBg: 'bg-[#EE4D2D] text-white' },
    GRAB: { label: 'Grab', short: 'GR', fulfillment: 'DELIVERY', merchant: true, icon: 'pos-merchant-grab.svg', iconBg: 'bg-[#00B14F] text-white' },
    DELIVERY: { label: 'Delivery', short: 'DL', fulfillment: 'DELIVERY', iconBg: 'bg-[#f3f4f6] text-[#111827] border border-[#e5e7eb]' },
};

export function orderChannelMeta(channel) {
    const key = String(channel || 'DINE_IN').toUpperCase();
    return Object.hasOwn(orderChannels, key) ? orderChannels[key] : orderChannels.DINE_IN;
}

export function isAwaitingStaticQris(order) {
    const channel = String(order?.payment_channel || '').toLowerCase();
    const status = String(order?.order_status || order?.status || '').toUpperCase();
    return ['qris_static', 'static_qris'].includes(channel)
        && (order?.payment_status || 'UNPAID') === 'UNPAID'
        && !['COMPLETED', 'CANCELLED', 'DIBATALKAN'].includes(status);
}
