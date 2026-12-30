# -*- coding: utf-8 -*-
{
    'name': "Invoice - Sistem Informasi Sertifikasi",

    'summary': """
        Modul invoice sistem informasi sertifikasi""",

    'description': """
        Modul notifikasi digunakan untuk mengorganisasikan data-data terkait invoice di sistem informasi sertifikasi
    """,

    'author': "Lembaga Sertifikasi Profesi Perbankan",
    'website': "http://www.lspp.or.id",

    # Categories can be used to filter modules in modules listing
    'application': True,
    'category': 'Course',
    'version': '0.1.1',

    # any module necessary for this one to work correctly
    'depends': ['base', 'mail', 'web', 'sis_kontak', 'sis_master_data', 'sis_kegiatan'],

    # always loaded
    'data': [
        'report/report_view.xml',
        'report/print_invoice.xml',
        'report/print_konfirmasi_pembayaran.xml',
        'security/security.xml',
        'security/ir.model.access.csv',        
        'views/views.xml',
        'views/templates.xml',
        'views/email_invoice_template.xml',
        'views/email_konfirmasi_pembayaran.xml',
        'data/sequences.xml'
    ],
    # only loaded in demonstration mode
    'demo': [
        'demo/demo.xml',
    ],
}