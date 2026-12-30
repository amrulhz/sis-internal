# -*- coding: utf-8 -*-
{
    'name': "Kegiatan Pengawas - Sistem Informasi Sertifikasi",

    'summary': """
        Modul penghubung antara data pengawas dan data kegiatan sistem informasi sertifikasi""",

    'description': """
        Modul penghubung antara data pengawas dan data kegiatan terkait Sistem Informasi Sertifikasi
        
    """,

    'author': "Lembaga Sertifikasi Profesi Perbankan",
    'website': "http://www.lspp.or.id",

    # Categories can be used to filter modules in modules listing
    'application': False,
    'auto_install': True,
    'category': 'Course',
    'version': '0.1.9',

    # any module necessary for this one to work correctly
    'depends': ['sis_kegiatan'],

    # always loaded
    'data': [
        'views/views.xml',
    ],
}