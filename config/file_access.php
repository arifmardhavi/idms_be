<?php

return [
    /*
     * Nama cookie yang menyimpan JWT untuk link file yang dibuka langsung
     * oleh browser (link biasa tidak mengirim header Authorization).
     */
    'cookie' => env('FILE_ACCESS_COOKIE', 'idms_file_token'),
    'cookie_samesite' => env('FILE_ACCESS_COOKIE_SAMESITE', 'lax'),
    'cookie_secure' => env('FILE_ACCESS_COOKIE_SECURE', false),

    /*
     * Username yang selalu memiliki akses (sama seperti daftar di AuthController).
     */
    'superusers' => ['admin', 'superadmin', 'faza.ahmad'],

    /*
     * Folder upload di public/ yang harus melewati middleware file.access.
     *
     * Setiap entri:
     * - table       : tabel yang menyimpan nama file (null = cukup permission).
     * - columns     : kolom pada tabel tersebut yang berisi nama file.
     * - permissions : salah satu permission (OR) yang boleh membuka file.
     *
     * Nama file tetap harus terdaftar di salah satu kolom. Ini mencegah user
     * yang punya permission membuka file sembarangan di folder tersebut.
     */
    'folders' => [
        // COI
        'coi/bapk' => [
            'table' => 'bapk_cois',
            'columns' => ['bapk_coi'],
            'permissions' => ['get_coi_bapk', 'get_coi'],
        ],
        'coi/certificates' => [
            'table' => 'cois',
            'columns' => ['coi_certificate', 'coi_old_certificate'],
            'permissions' => ['get_coi'],
        ],
        'coi/re_engineer' => [
            'table' => 'cois',
            'columns' => ['re_engineer_certificate'],
            'permissions' => ['get_coi'],
        ],
        'coi/reports' => [
            'table' => 'report_cois',
            'columns' => ['report_coi'],
            'permissions' => ['get_coi_report', 'get_coi', 'get_coi_bapk'],
        ],
        'coi/rla' => [
            'table' => 'cois',
            'columns' => ['rla_certificate', 'rla_old_certificate'],
            'permissions' => ['get_coi'],
        ],

        // PLO
        'plo/bapk' => [
            'table' => 'bapk_plos',
            'columns' => ['bapk_plo'],
            'permissions' => ['get_plo_bapk', 'get_plo'],
        ],
        'plo/certificates' => [
            'table' => 'plos',
            'columns' => ['plo_certificate', 'plo_old_certificate'],
            'permissions' => ['get_plo'],
        ],
        'plo/reports' => [
            'table' => 'report_plos',
            'columns' => ['report_plo'],
            'permissions' => ['get_plo_report', 'get_plo', 'get_plo_bapk'],
        ],
        'plo/rla' => [
            'table' => 'plos',
            'columns' => ['rla_certificate', 'rla_old_certificate'],
            'permissions' => ['get_plo'],
        ],

        // Izin Disnaker
        'izin_disnaker/certificates' => [
            'table' => 'izin_disnakers',
            'columns' => ['izin_disnaker_certificate', 'izin_disnaker_old_certificate'],
            'permissions' => ['get_izin_disnaker'],
        ],
        'izin_disnaker/re_engineer' => [
            'table' => 'izin_disnakers',
            'columns' => ['re_engineer_certificate'],
            'permissions' => ['get_izin_disnaker'],
        ],
        'izin_disnaker/reports' => [
            'table' => 'report_izin_disnakers',
            'columns' => ['report_izin_disnaker'],
            'permissions' => ['get_izin_disnaker', 'get_izin_disnaker_bapk'],
        ],
        'izin_disnaker/rla' => [
            'table' => 'izin_disnakers',
            'columns' => ['rla_certificate', 'rla_old_certificate'],
            'permissions' => ['get_izin_disnaker'],
        ],

        // Izin Operasi
        'izin_operasi/certificates' => [
            'table' => 'izin_operasis',
            'columns' => ['izin_operasi_certificate', 'izin_operasi_old_certificate'],
            'permissions' => ['get_izin_operasi'],
        ],
        'izin_operasi/re_engineer' => [
            'table' => null,
            'columns' => [],
            'permissions' => ['get_izin_operasi'],
        ],
        'izin_operasi/reports' => [
            'table' => 'report_izin_operasis',
            'columns' => ['report_izin_operasi'],
            'permissions' => ['get_izin_operasi', 'get_izin_operasi_bapk'],
        ],
        'izin_operasi/rla' => [
            'table' => 'izin_operasis',
            'columns' => ['rla_certificate', 'rla_old_certificate'],
            'permissions' => ['get_izin_operasi'],
        ],

        // Izin Usaha, NIB, Sertifikat, SKHP
        'izin_usaha' => [
            'table' => 'izin_usahas',
            'columns' => ['izin_usaha_file'],
            'permissions' => ['get_izin_usaha'],
        ],
        'nib' => [
            'table' => 'nibs',
            'columns' => ['nib_file'],
            'permissions' => ['get_nib'],
        ],
        'sertifikat_kalibrasi' => [
            'table' => 'sertifikat_kalibrasis',
            'columns' => ['file_sertifikat_kalibrasi', 'file_old_sertifikat_kalibrasi'],
            'permissions' => ['get_sertifikat_kalibrasi'],
        ],
        'skhp' => [
            'table' => 'skhps',
            'columns' => ['file_skhp', 'file_old_skhp'],
            'permissions' => ['get_skhp'],
        ],

        // Engineering & quality
        'engineering_data/datasheet' => [
            'table' => 'datasheets',
            'columns' => ['datasheet_file'],
            'permissions' => ['get_equipment_data_sheet'],
        ],
        'engineering_data/ga_drawing' => [
            'table' => 'ga_drawings',
            'columns' => ['drawing_file'],
            'permissions' => ['get_equipment_data_ga_drawing'],
        ],
        'engineering_data/mdr' => [
            'table' => 'mdr_items',
            'columns' => ['file_name'],
            'permissions' => ['get_equipment_data_mdr_folder'],
        ],
        'eca_fsca' => [
            'table' => 'eca_fscas',
            'columns' => ['eca_fsca_file'],
            'permissions' => ['get_eca_fsca'],
        ],
        'ems' => [
            'table' => 'ems',
            'columns' => ['ems_file'],
            'permissions' => ['get_fitur_ems'],
        ],
        'gms' => [
            'table' => 'gms',
            'columns' => ['gms_file'],
            'permissions' => ['get_fitur_gms'],
        ],
        'iso_metric' => [
            'table' => 'iso_metrics',
            'columns' => ['iso_metric_file'],
            'permissions' => ['get_iso_metric'],
        ],
        'p_id' => [
            'table' => 'p_ids',
            'columns' => ['p_id_file'],
            'permissions' => ['get_pid'],
        ],
        'pir' => [
            'table' => 'pirs',
            'columns' => ['pir_file'],
            'permissions' => ['get_pir_readiness_ta'],
        ],
        'project_specs' => [
            'table' => 'project_specs',
            'columns' => ['project_spec_file'],
            'permissions' => ['get_project_spec'],
        ],

        // Contract (baru)
        'contract_new' => [
            'table' => 'contract_news',
            'columns' => ['contract_file'],
            'permissions' => ['get_contract'],
        ],
        'contract_new/amandemen/ba_agreement' => [
            'table' => 'amandemen_news',
            'columns' => ['ba_agreement_file'],
            'permissions' => [
                'get_contract_amandemen_lumpsum',
                'get_contract_amandemen_po_jasa',
                'get_contract_amandemen_po_material',
                'get_contract_amandemen_unit',
                'get_contract',
            ],
        ],
        'contract_new/amandemen/principle_permit' => [
            'table' => 'amandemen_news',
            'columns' => ['principle_permit_file'],
            'permissions' => [
                'get_contract_amandemen_lumpsum',
                'get_contract_amandemen_po_jasa',
                'get_contract_amandemen_po_material',
                'get_contract_amandemen_unit',
                'get_contract',
            ],
        ],
        'contract_new/amandemen/result_amandemen' => [
            'table' => 'amandemen_news',
            'columns' => ['result_amandemen_file'],
            'permissions' => [
                'get_contract_amandemen_lumpsum',
                'get_contract_amandemen_po_jasa',
                'get_contract_amandemen_po_material',
                'get_contract_amandemen_unit',
                'get_contract',
            ],
        ],
        'contract_new/lumpsum/progress' => [
            'table' => 'lumpsum_progress_news',
            'columns' => ['progress_file'],
            'permissions' => ['get_contract_progress_lumpsum', 'get_contract'],
        ],
        'contract_new/lumpsum/receipt' => [
            'table' => 'termin_receipt_news',
            'columns' => ['receipt_file'],
            'permissions' => [
                'get_contract_termin_lumpsum',
                'get_contract_penagihan_lumpsum',
                'get_contract',
            ],
        ],
        'contract_new/meeting_notes' => [
            'table' => 'contract_news',
            'columns' => ['meeting_notes'],
            'permissions' => ['get_contract'],
        ],
        'contract_new/payment' => [
            'table' => null,
            'columns' => [],
            'permissions' => ['get_contract_penagihan_lumpsum', 'get_contract_termin_lumpsum', 'get_contract'],
        ],
        'contract_new/receipt' => [
            'table' => null,
            'columns' => [],
            'permissions' => ['get_contract'],
        ],
        'contract_new/spk' => [
            'table' => 'spk_news',
            'columns' => ['spk_file'],
            'permissions' => ['get_contract_spk_unit', 'get_contract'],
        ],
        'contract_new/spk/progress' => [
            'table' => 'spk_progress_news',
            'columns' => ['progress_file'],
            'permissions' => ['get_contract_progress_unit', 'get_contract'],
        ],
        'contract_new/spk/receipt' => [
            'table' => 'spk_news',
            'columns' => ['receipt_file'],
            'permissions' => ['get_contract_spk_unit', 'get_contract'],
        ],

        // Laporan inspection
        'laporan_inspection/breakdown_report' => [
            'table' => 'breakdown_reports',
            'columns' => ['laporan_file'],
            'permissions' => [
                'get_laporan_inspection_breakdown_report_stationary',
                'get_laporan_inspection_breakdown_report_non_stationary',
            ],
        ],
        'laporan_inspection/external_inspection' => [
            'table' => 'external_inspections',
            'columns' => ['laporan_file'],
            'permissions' => ['get_laporan_inspection_external_inspection'],
        ],
        'laporan_inspection/internal_inspection' => [
            'table' => 'internal_inspections',
            'columns' => ['laporan_file'],
            'permissions' => ['get_laporan_inspection_internal_inspection'],
        ],
        'laporan_inspection/onstream_inspection' => [
            'table' => 'onstream_inspections',
            'columns' => ['laporan_file'],
            'permissions' => ['get_laporan_inspection_onstream_inspection'],
        ],
        'laporan_inspection/overhaul' => [
            'table' => 'overhauls',
            'columns' => ['laporan_file'],
            'permissions' => ['get_laporan_inspection_overhaul'],
        ],
        'laporan_inspection/preventive' => [
            'table' => 'preventives',
            'columns' => ['laporan_file'],
            'permissions' => ['get_laporan_inspection_preventive_maintenance'],
        ],
        'laporan_inspection/surveillance' => [
            'table' => 'surveillances',
            'columns' => ['laporan_file'],
            'permissions' => [
                'get_laporan_inspection_surveillance_stationary',
                'get_laporan_inspection_surveillance_non_stationary',
            ],
        ],

        // Readiness TA
        'readiness_ta/jasa/job_plan/boq' => [
            'table' => 'job_plan_jasas',
            'columns' => ['boq_file'],
            'permissions' => ['get_readiness_ta_jasa', 'get_readiness_ta_base'],
        ],
        'readiness_ta/jasa/job_plan/kak' => [
            'table' => 'job_plan_jasas',
            'columns' => ['kak_file'],
            'permissions' => ['get_readiness_ta_jasa', 'get_readiness_ta_base'],
        ],
        'readiness_ta/jasa/rekomendasi' => [
            'table' => 'rekomendasi_jasas',
            'columns' => ['rekomendasi_file'],
            'permissions' => ['get_readiness_ta_jasa', 'get_readiness_ta_base'],
        ],
        'readiness_ta/material/delivery' => [
            'table' => 'delivery_materials',
            'columns' => ['delivery_file'],
            'permissions' => ['get_readiness_ta_material', 'get_readiness_ta_base'],
        ],
        'readiness_ta/material/job_plan/boq' => [
            'table' => 'job_plan_materials',
            'columns' => ['boq_file'],
            'permissions' => ['get_readiness_ta_material', 'get_readiness_ta_base'],
        ],
        'readiness_ta/material/job_plan/kak' => [
            'table' => 'job_plan_materials',
            'columns' => ['kak_file'],
            'permissions' => ['get_readiness_ta_material', 'get_readiness_ta_base'],
        ],
        'readiness_ta/material/rekomendasi' => [
            'table' => 'rekomendasi_materials',
            'columns' => ['rekomendasi_file'],
            'permissions' => ['get_readiness_ta_material', 'get_readiness_ta_base'],
        ],
        'readiness_ta/jasa/contract' => [
            'table' => null,
            'columns' => [],
            'permissions' => ['get_readiness_ta_jasa', 'get_readiness_ta_base'],
        ],
        'readiness_ta/material/po' => [
            'table' => null,
            'columns' => [],
            'permissions' => ['get_readiness_ta_material', 'get_readiness_ta_base'],
        ],

        // Readiness OH (overhaul)
        'readiness_oh/jasa/job_plan/boq' => [
            'table' => 'job_plan_jasa_ohs',
            'columns' => ['boq_file'],
            'permissions' => ['get_progress_overhaul_jasa', 'get_progress_overhaul_base'],
        ],
        'readiness_oh/jasa/job_plan/kak' => [
            'table' => 'job_plan_jasa_ohs',
            'columns' => ['kak_file'],
            'permissions' => ['get_progress_overhaul_jasa', 'get_progress_overhaul_base'],
        ],
        'readiness_oh/jasa/rekomendasi' => [
            'table' => 'rekomendasi_jasa_ohs',
            'columns' => ['rekomendasi_file'],
            'permissions' => ['get_progress_overhaul_jasa', 'get_progress_overhaul_base'],
        ],
        'readiness_oh/material/delivery' => [
            'table' => 'delivery_material_ohs',
            'columns' => ['delivery_file'],
            'permissions' => ['get_progress_overhaul_material', 'get_progress_overhaul_base'],
        ],
        'readiness_oh/material/job_plan/boq' => [
            'table' => 'job_plan_material_ohs',
            'columns' => ['boq_file'],
            'permissions' => ['get_progress_overhaul_material', 'get_progress_overhaul_base'],
        ],
        'readiness_oh/material/job_plan/kak' => [
            'table' => 'job_plan_material_ohs',
            'columns' => ['kak_file'],
            'permissions' => ['get_progress_overhaul_material', 'get_progress_overhaul_base'],
        ],
        'readiness_oh/material/rekomendasi' => [
            'table' => 'rekomendasi_material_ohs',
            'columns' => ['rekomendasi_file'],
            'permissions' => ['get_progress_overhaul_material', 'get_progress_overhaul_base'],
        ],

        // Readiness RTNRT (routine)
        'readiness_rtnrt/jasa/job_plan/boq' => [
            'table' => 'job_plan_jasa_rtnrts',
            'columns' => ['boq_file'],
            'permissions' => ['get_routine_jasa', 'get_routine_base'],
        ],
        'readiness_rtnrt/jasa/job_plan/kak' => [
            'table' => 'job_plan_jasa_rtnrts',
            'columns' => ['kak_file'],
            'permissions' => ['get_routine_jasa', 'get_routine_base'],
        ],
        'readiness_rtnrt/jasa/rekomendasi' => [
            'table' => 'rekomendasi_jasa_rtnrts',
            'columns' => ['rekomendasi_file'],
            'permissions' => ['get_routine_jasa', 'get_routine_base'],
        ],
        'readiness_rtnrt/material/delivery' => [
            'table' => 'delivery_material_rtnrts',
            'columns' => ['delivery_file'],
            'permissions' => ['get_routine_material', 'get_routine_base'],
        ],
        'readiness_rtnrt/material/job_plan/boq' => [
            'table' => 'job_plan_material_rtnrts',
            'columns' => ['boq_file'],
            'permissions' => ['get_routine_material', 'get_routine_base'],
        ],
        'readiness_rtnrt/material/job_plan/kak' => [
            'table' => 'job_plan_material_rtnrts',
            'columns' => ['kak_file'],
            'permissions' => ['get_routine_material', 'get_routine_base'],
        ],
        'readiness_rtnrt/material/rekomendasi' => [
            'table' => 'rekomendasi_material_rtnrts',
            'columns' => ['rekomendasi_file'],
            'permissions' => ['get_routine_material', 'get_routine_base'],
        ],

        // Historical memorandum
        'historical_memorandum' => [
            'table' => 'historical_memorandum',
            'columns' => ['memorandum_file'],
            'permissions' => ['get_historical_memorandum'],
        ],
        'historical_memorandum/lampiran' => [
            'table' => 'lampiran_memos',
            'columns' => ['lampiran_memo'],
            'permissions' => ['get_historical_memorandum_lampiran'],
        ],
    ],

    /*
     * File ZIP di root public/ yang dibuat oleh controller dan diunduh
     * langsung lewat browser. Isinya sudah terdaftar lewat modul asal.
     */
    'files' => [
        'coi_certificates.zip' => ['permissions' => ['get_coi']],
        'eca_fsca_files.zip' => ['permissions' => ['get_eca_fsca']],
        'ems_files.zip' => ['permissions' => ['get_fitur_ems']],
        'file_historical_memorandum.zip' => ['permissions' => ['get_historical_memorandum']],
        'file_lampiran_memo.zip' => ['permissions' => ['get_historical_memorandum_lampiran']],
        'file_sertifikat_kalibrasi.zip' => ['permissions' => ['get_sertifikat_kalibrasi']],
        'file_skhp.zip' => ['permissions' => ['get_skhp']],
        'gms_files.zip' => ['permissions' => ['get_fitur_gms']],
        'iso_metric_files.zip' => ['permissions' => ['get_iso_metric']],
        'izin_disnaker_certificates.zip' => ['permissions' => ['get_izin_disnaker']],
        'izin_operasi_certificates.zip' => ['permissions' => ['get_izin_operasi']],
        'plo_certificates.zip' => ['permissions' => ['get_plo']],
    ],
];
