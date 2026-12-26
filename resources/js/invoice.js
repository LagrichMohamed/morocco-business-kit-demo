export function neededItems(items, conditions) {
    return items.filter(({ condition }) => condition === null || conditions.includes(condition));
}

export function missingItems(items, conditions, shown) {
    return neededItems(items, conditions).filter(({ key }) => !shown.includes(key));
}
