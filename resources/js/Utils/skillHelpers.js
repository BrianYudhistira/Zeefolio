export const PROFICIENCY_LABELS = {
    1: "Beginner",
    2: "Elementary",
    3: "Intermediate",
    4: "Advanced",
    5: "Expert",
};

export function parseSkillNames(rawSkills) {
    if (!rawSkills) return [];
    return String(rawSkills)
        .split(",")
        .map((name) => name.trim())
        .filter(Boolean);
}
