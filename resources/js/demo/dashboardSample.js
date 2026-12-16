// Illustration only. Nothing here comes from the shop database or a rate service.
export const dashboardSample = {
    salesToday: 8940000,
    salesReceipts: 4,
    piecesSold: 5,
    chartMax: 12000000,
    chartTicks: [0, 3000000, 6000000, 9000000, 12000000],
    estimate: {
        oldWeight: { kyattha: '0', pae: '8', yway: '0' },
        newWeight: { kyattha: '1', pae: '0', yway: '0' },
    },
    trend: [
        { day: 20, amount: 6000000 }, { day: 21, amount: 7100000 },
        { day: 22, amount: 5500000 }, { day: 23, amount: 8000000 },
        { day: 24, amount: 10500000 }, { day: 25, amount: 8200000 },
        { day: 26, amount: 8900000 },
    ],
    transactions: [
        { reference: 'DEMO-001', type: 'sale', at: '2025-01-26T07:47:00Z', amount: 8940000 },
        { reference: 'DEMO-002', type: 'buyback', at: '2025-01-26T04:35:00Z', amount: -4200000 },
        { reference: 'DEMO-003', type: 'exchange', at: '2025-01-25T10:12:00Z', amount: 5325000 },
    ],
};
