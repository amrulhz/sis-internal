# -*- coding: utf-8 -*-
from odoo import http

# class SisKontak(http.Controller):
#     @http.route('/sis_kontak/sis_kontak/', auth='public')
#     def index(self, **kw):
#         return "Hello, world"

#     @http.route('/sis_kontak/sis_kontak/objects/', auth='public')
#     def list(self, **kw):
#         return http.request.render('sis_kontak.listing', {
#             'root': '/sis_kontak/sis_kontak',
#             'objects': http.request.env['sis_kontak.sis_kontak'].search([]),
#         })

#     @http.route('/sis_kontak/sis_kontak/objects/<model("sis_kontak.sis_kontak"):obj>/', auth='public')
#     def object(self, obj, **kw):
#         return http.request.render('sis_kontak.object', {
#             'object': obj
#         })