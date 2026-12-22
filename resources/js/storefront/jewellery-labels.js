export function jewelleryTypeName(type, lang) {
    const labels = {
        ring: ['Ring', 'လက်စွပ်'], necklace: ['Necklace', 'လည်ဆွဲ'], bracelet: ['Bracelet', 'လက်ကောက်'],
        pendant: ['Pendant', 'ဆွဲသီး'], earrings: ['Earrings', 'နားကပ်'], brooch: ['Brooch', 'ရင်ထိုး'],
    };
    return labels[type]?.[lang === 'my' ? 1 : 0] ?? type.replaceAll('_', ' ');
}
