<?php

namespace App\Enums;

enum RoleCode: string
{
    case ADMINISTRATOR = 'administrator';
    case SUPER_ADMIN = 'super_admin';
    case DIREKSI = 'direksi';
    case WAKIL_DIREKTUR = 'wakil_direktur';
    case MANAJER_PELAYANAN = 'manajer_pelayanan';
    case MANAJER_KEUANGAN = 'manajer_keuangan';
    case KEPALA_FARMASI = 'kepala_farmasi';
    case KEPALA_REKAM_MEDIS = 'kepala_rekam_medis';
    case TIM_CASEMIX = 'tim_casemix';
    case KEPALA_RAWAT_INAP = 'kepala_rawat_inap';
    case KEPALA_RAWAT_JALAN = 'kepala_rawat_jalan';
    case KEPALA_IGD = 'kepala_igd';
    case KEPALA_LABORATORIUM = 'kepala_laboratorium';
    case KEPALA_RADIOLOGI = 'kepala_radiologi';
    case TIM_IT = 'tim_it';

    // Role Operasional Klinis Existing
    case DOKTER = 'dokter';
    case PERAWAT = 'perawat';
    case PENDAFTARAN = 'pendaftaran';
    case FARMASI = 'farmasi';
    case LABORATORIUM = 'laboratorium';
    case RADIOLOGI = 'radiologi';
    case CASEMIX = 'casemix';

    public function label(): string
    {
        return match ($this) {
            self::ADMINISTRATOR => 'Administrator',
            self::SUPER_ADMIN => 'Super Admin',
            self::DIREKSI => 'Direksi',
            self::WAKIL_DIREKTUR => 'Wakil Direktur',
            self::MANAJER_PELAYANAN => 'Manajer Pelayanan',
            self::MANAJER_KEUANGAN => 'Manajer Keuangan',
            self::KEPALA_FARMASI => 'Kepala Instalasi Farmasi',
            self::KEPALA_REKAM_MEDIS => 'Kepala Rekam Medis',
            self::TIM_CASEMIX => 'Tim Casemix',
            self::KEPALA_RAWAT_INAP => 'Kepala Rawat Inap',
            self::KEPALA_RAWAT_JALAN => 'Kepala Rawat Jalan',
            self::KEPALA_IGD => 'Kepala IGD',
            self::KEPALA_LABORATORIUM => 'Kepala Laboratorium',
            self::KEPALA_RADIOLOGI => 'Kepala Radiologi',
            self::TIM_IT => 'Tim IT',
            self::DOKTER => 'Dokter',
            self::PERAWAT => 'Perawat',
            self::PENDAFTARAN => 'Petugas Pendaftaran',
            self::FARMASI => 'Farmasi',
            self::LABORATORIUM => 'Laboratorium',
            self::RADIOLOGI => 'Radiologi',
            self::CASEMIX => 'Casemix',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::ADMINISTRATOR, self::SUPER_ADMIN => 'primary',
            self::DIREKSI, self::WAKIL_DIREKTUR => 'dark',
            self::MANAJER_KEUANGAN => 'success',
            self::MANAJER_PELAYANAN, self::DOKTER => 'success',
            self::KEPALA_FARMASI, self::FARMASI => 'secondary',
            self::KEPALA_REKAM_MEDIS, self::TIM_CASEMIX, self::CASEMIX => 'info',
            self::KEPALA_IGD, self::PENDAFTARAN => 'warning',
            self::KEPALA_RAWAT_INAP, self::KEPALA_RAWAT_JALAN, self::PERAWAT => 'info',
            self::KEPALA_LABORATORIUM, self::LABORATORIUM => 'dark',
            self::KEPALA_RADIOLOGI, self::RADIOLOGI, self::TIM_IT => 'primary',
        };
    }
}
