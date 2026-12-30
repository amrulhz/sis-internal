# -*- coding: utf-8 -*-
from odoo import http

# class SisKontakTest(http.Controller):
#     @http.route('/sis_kontak_test/sis_kontak_test/', auth='public')
#     def index(self, **kw):
#         return "Hello, world"

#     @http.route('/sis_kontak_test/sis_kontak_test/objects/', auth='public')
#     def list(self, **kw):
#         return http.request.render('sis_kontak_test.listing', {
#             'root': '/sis_kontak_test/sis_kontak_test',
#             'objects': http.request.env['sis_kontak_test.sis_kontak_test'].search([]),
#         })

#     @http.route('/sis_kontak_test/sis_kontak_test/objects/<model("sis_kontak_test.sis_kontak_test"):obj>/', auth='public')
#     def object(self, obj, **kw):
#         return http.request.render('sis_kontak_test.object', {
#             'object': obj
#         })