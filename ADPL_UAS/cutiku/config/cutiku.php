<?php

return [
    // Jam batas masuk; check-in setelah jam ini berstatus TELAT.
    'jam_batas_masuk' => env('JAM_BATAS_MASUK', '09:00'),

    // Ambang sisa cuti dianggap hampir habis (hari) untuk dashboard HRD.
    'saldo_menipis' => (int) env('SALDO_MENIPIS', 2),
];
