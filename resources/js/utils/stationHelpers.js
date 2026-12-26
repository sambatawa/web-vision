export function pickDefaultStation(carton) {
    if (!carton || !Array.isArray(carton.stations) || carton.stations.length === 0) {
        return 1;
    }
    const firstFail = carton.stations.find((s) => s.status === 'FAIL');
    return firstFail ? firstFail.station_no : carton.stations[0].station_no;
}
