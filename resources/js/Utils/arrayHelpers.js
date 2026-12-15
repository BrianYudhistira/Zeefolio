export function toggleArrayItem(items = [], value) {
    return items.includes(value)
        ? items.filter((item) => item !== value)
        : [...items, value];
}
