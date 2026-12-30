# -*- coding: utf-8 -*-
from odoo import http

# class SisKegiatanTest(http.Controller):
#     @http.route('/sis_kegiatan_test/sis_kegiatan_test/', auth='public')
#     def index(self, **kw):
#         return "Hello, world"

#     @http.route('/sis_kegiatan_test/sis_kegiatan_test/objects/', auth='public')
#     def list(self, **kw):
#         return http.request.render('sis_kegiatan_test.listing', {
#             'root': '/sis_kegiatan_test/sis_kegiatan_test',
#             'objects': http.request.env['sis_kegiatan_test.sis_kegiatan_test'].search([]),
#         })

#     @http.route('/sis_kegiatan_test/sis_kegiatan_test/objects/<model("sis_kegiatan_test.sis_kegiatan_test"):obj>/', auth='public')
#     def object(self, obj, **kw):
#         return http.request.render('sis_kegiatan_test.object', {
#             'object': obj
#         })