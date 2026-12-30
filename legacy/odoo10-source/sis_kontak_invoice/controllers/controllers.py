# -*- coding: utf-8 -*-
from odoo import http

# class SisKontakInvoice(http.Controller):
#     @http.route('/sis_kontak_invoice/sis_kontak_invoice/', auth='public')
#     def index(self, **kw):
#         return "Hello, world"

#     @http.route('/sis_kontak_invoice/sis_kontak_invoice/objects/', auth='public')
#     def list(self, **kw):
#         return http.request.render('sis_kontak_invoice.listing', {
#             'root': '/sis_kontak_invoice/sis_kontak_invoice',
#             'objects': http.request.env['sis_kontak_invoice.sis_kontak_invoice'].search([]),
#         })

#     @http.route('/sis_kontak_invoice/sis_kontak_invoice/objects/<model("sis_kontak_invoice.sis_kontak_invoice"):obj>/', auth='public')
#     def object(self, obj, **kw):
#         return http.request.render('sis_kontak_invoice.object', {
#             'object': obj
#         })