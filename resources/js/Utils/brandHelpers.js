export function getBrandSuffix(appName = "ZeeFolio") {
    return appName.toLowerCase() === "zeefolio" ? "eeFolio" : appName;
}
