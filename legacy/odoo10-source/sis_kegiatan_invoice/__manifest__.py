# -*- coding: utf-8 -*-
{
    'name': "Kegiatan Tagihan - Sistem Informasi Sertifikasi",

    'summary': """
        Modul penghubung antara data kegiatan dan data tagihan sistem informasi sertifikasi""",

    'description': """
        Modul penghubung antara data kegiatan dan data tagihan terkait Sistem Informasi Sertifikasi
        
    """,

    'author': "Lembaga Sertifikasi Profesi Perbankan",
    'website': "http://www.lspp.or.id",

    # Categories can be used to filter modules in modules listing
    'application': False,
    'auto_install': True,
    'category': 'Course',
    'version': '1.0.0',

    # any module necessary for this one to work correctly
    'depends': ['sis_kegiatan','sis_invoice'],

    # always loaded
    'data': [
        #'security/security.xml',
        #'security/ir.model.access.csv',
        'views/views.xml',
        'views/templates.xml',
    ],
    # only loaded in demonstration mode
    'demo': [
        'demo/demo.xml',
    ],
}