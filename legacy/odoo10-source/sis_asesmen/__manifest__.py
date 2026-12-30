# -*- coding: utf-8 -*-
{
    'name': "Asesmen - Sistem Informasi Sertifikasi",

    'summary': """
        Modul asesmen sistem informasi sertifikasi""",

    'description': """
        Modul asesmen digunakan untuk mengorganisasikan data-data terkait asesmen mulai dari pendaftaran sampai dengan hasil uji di sistem informasi sertifikasi
    """,

    'author': "Lembaga Sertifikasi Profesi Perbankan",
    'website': "http://www.lspp.or.id",

    # Categories can be used to filter modules in modules listing
    'application': True,
    'category': 'Course',
    'version': '0.1.1',

    # any module necessary for this one to work correctly
    'depends': ['base', 'mail', 'web', 'sis_kegiatan', 'sis_master_data', 'sis_kontak', 'sis_invoice'],

    # always loaded
    'data': [
        'security/security.xml',
        'security/ir.model.access.csv',        
        'views/views.xml',
        'views/templates.xml',
        'wizard/wizard_view.xml',
        'views/email_notif_asesor_template.xml'
    ],
    # only loaded in demonstration mode
    'demo': [
        'demo/demo.xml',
    ],
}