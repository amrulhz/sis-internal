# -*- coding: utf-8 -*-
from odoo import http

# class SisKegiatanInvoice(http.Controller):
#     @http.route('/sis_kegiatan_invoice/sis_kegiatan_invoice/', auth='public')
#     def index(self, **kw):
#         return "Hello, world"

#     @http.route('/sis_kegiatan_invoice/sis_kegiatan_invoice/objects/', auth='public')
#     def list(self, **kw):
#         return http.request.render('sis_kegiatan_invoice.listing', {
#             'root': '/sis_kegiatan_invoice/sis_kegiatan_invoice',
#             'objects': http.request.env['sis_kegiatan_invoice.sis_kegiatan_invoice'].search([]),
#         })

#     @http.route('/sis_kegiatan_invoice/sis_kegiatan_invoice/objects/<model("sis_kegiatan_invoice.sis_kegiatan_invoice"):obj>/', auth='public')
#     def object(self, obj, **kw):
#         return http.request.render('sis_kegiatan_invoice.object', {
#             'object': obj
#         })