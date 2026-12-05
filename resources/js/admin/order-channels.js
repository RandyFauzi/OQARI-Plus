export const orderChannels = {
    DINE_IN: { label: 'Dine In', short: 'DI', fulfillment: 'DINE_IN', iconBg: 'bg-[#fff6f0] text-[#df5826] border border-[#ffd2b8]' },
    TAKEAWAY: { label: 'Takeaway', short: 'TA', fulfillment: 'TAKEAWAY', iconBg: 'bg-[#f3f4f6] text-[#111827] border border-[#e5e7eb]' },
    GOJEK: { label: 'Gojek', short: 'GO', fulfillment: 'DELIVERY', merchant: true, badgeClass: 'bg-[#ecfdf3] text-[#00880c] border-[#bbf7d0]', iconBg: 'bg-[#00AA13] text-white' },
    SHOPEE: { label: 'Shopee', short: 'SH', fulfillment: 'DELIVERY', merchant: true, badgeClass: 'bg-[#fff1ed] text-[#ee4d2d] border-[#fed7cc]', iconBg: 'bg-[#EE4D2D] text-white' },
    GRAB: { label: 'Grab', short: 'GR', fulfillment: 'DELIVERY', merchant: true, badgeClass: 'bg-[#ecfdf5] text-[#009e47] border-[#a7f3d0]', iconBg: 'bg-[#00B14F] text-white' },
    DELIVERY: { label: 'Delivery', short: 'DL', fulfillment: 'DELIVERY', iconBg: 'bg-[#f3f4f6] text-[#111827] border border-[#e5e7eb]' },
};

export function orderChannelMeta(channel) {
    const key = String(channel || 'DINE_IN').toUpperCase();
    return Object.hasOwn(orderChannels, key) ? orderChannels[key] : orderChannels.DINE_IN;
}
