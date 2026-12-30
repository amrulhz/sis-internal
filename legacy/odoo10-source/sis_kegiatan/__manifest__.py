# -*- coding: utf-8 -*-
{
    'name': "Kegiatan - Sistem Informasi Sertifikasi",

    'summary': """
        Modul kegiatan sistem informasi sertifikasi""",

    'description': """
        Modul kegiatan digunakan untuk mengorganisasikan data-data terkait kegiatan registrasi atau refreshment dalam pengambilan sertifikasi
    """,

    'author': "Lembaga Sertifikasi Profesi Perbankan",
    'website': "http://www.lspp.or.id",

    # Categories can be used to filter modules in modules listing
    'application': True,    
    'auto_install': False,
    'category': 'Course',
    'version': '0.2.1',

    # any module necessary for this one to work correctly
    'depends': ['base', 'mail', 'web', 'sis_master_data', 'sis_kontak'],

    # always loaded
    'data': [
        'report/report_view.xml',
        'report/print_absensi_ruang.xml',
        'report/print_absensi_pengawas.xml',
        'report/print_lampiran_peserta_uji.xml',
        'report/report_penegasan_list_peserta.xml',
        'security/security.xml',
        'security/ir.model.access.csv',        
        'views/views.xml',
        'views/templates.xml',
        'views/email_surat_penegasan_template.xml',
        'views/email_surat_penegasan_pic_template.xml',
        'views/email_surat_penegasan_assessment_template.xml',
        'wizard/wizard_view.xml',
        'report/report_fr_ia_01.xml',
        'report/report_fr_ia_08.xml',
        'report/report_fr_ia_11.xml',
        'report/report_fr_apl_01.xml',
        'report/report_fr_apl_02.xml',
        'report/report_fr_apl_05.xml',
        'report/report_fr_apl_09.xml',
        'report/report_fr_ak_01.xml',
        'report/report_fr_ak_02.xml',
        'report/report_fr_ak_03.xml',
        'report/report_fr_ak_04.xml',
        'report/report_paket_01.xml',
        'report/report_surat_pernyataan.xml'
    ],
    # only loaded in demonstration mode
    'demo': [
        'demo/demo.xml',
    ],
}