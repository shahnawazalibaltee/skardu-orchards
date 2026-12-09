/**
 * Computes genuine savings for a pack variant — either from an admin-set
 * compare_at_price or real bulk-pack value relative to the smallest weighted pack.
 * Returns null when pricing is linear (never fabricates discounts).
 */
export function getVariantSavings(variant, allVariants = []) {
    if (!variant || !variant.price) return null;

    if (variant.compare_at_price && variant.compare_at_price > variant.price) {
        const saveAmount = variant.compare_at_price - variant.price;
        const savePct = Math.round((saveAmount / variant.compare_at_price) * 100);
        return {
            type: 'compare',
            compareAt: variant.compare_at_price,
            saveAmount,
            savePct,
            label: `Save PKR ${saveAmount.toLocaleString('en-PK')}`,
            detail: `Save PKR ${saveAmount.toLocaleString('en-PK')} (${savePct}% off)`,
        };
    }

    const grams = Number(variant.weight_grams || 0);
    if (grams <= 0 || !Array.isArray(allVariants) || allVariants.length < 2) {
        return null;
    }

    const weighted = allVariants.filter(
        (v) => Number(v.weight_grams || 0) > 0 && Number(v.price || 0) > 0
    );
    if (weighted.length < 2) return null;

    const smallest = weighted.reduce((min, v) =>
        Number(v.weight_grams) < Number(min.weight_grams) ? v : min
    );

    if (Number(smallest.weight_grams) >= grams) return null;

    const equivalentAtSmallRate = Math.round((smallest.price / smallest.weight_grams) * grams);
    const saveAmount = equivalentAtSmallRate - variant.price;
    const savePct = Math.round((saveAmount / equivalentAtSmallRate) * 100);

    if (saveAmount < 50 || savePct < 3) return null;

    return {
        type: 'bulk',
        compareAt: null,
        saveAmount,
        savePct,
        baseWeight: smallest.weight,
        label: `Save PKR ${saveAmount.toLocaleString('en-PK')}`,
        detail: `Save PKR ${saveAmount.toLocaleString('en-PK')} (${savePct}%) vs ${smallest.weight} packs`,
    };
}
