<?php

namespace App\Http\Controllers;

class RiwayatController extends Controller
{
    /**
     * Tampilkan halaman riwayat transaksi.
     * Data JSON diambil via OrderController::history() (route: riwayat.data).
     * Pembayaran via OrderController::pay() (route: riwayat.pay).
     * Pembatalan via OrderController::cancel() (route: riwayat.cancel).
     */
    public function index()
    {
        return view('riwayat.index', ['pageKey' => 'riwayat']);
    }
}
