# -*- coding: utf-8 -*-
from odoo import http

# class SisBankSoal(http.Controller):
#     @http.route('/sis_bank_soal/sis_bank_soal/', auth='public')
#     def index(self, **kw):
#         return "Hello, world"

#     @http.route('/sis_bank_soal/sis_bank_soal/objects/', auth='public')
#     def list(self, **kw):
#         return http.request.render('sis_bank_soal.listing', {
#             'root': '/sis_bank_soal/sis_bank_soal',
#             'objects': http.request.env['sis_bank_soal.sis_bank_soal'].search([]),
#         })

#     @http.route('/sis_bank_soal/sis_bank_soal/objects/<model("sis_bank_soal.sis_bank_soal"):obj>/', auth='public')
#     def object(self, obj, **kw):
#         return http.request.render('sis_bank_soal.object', {
#             'object': obj
#         })