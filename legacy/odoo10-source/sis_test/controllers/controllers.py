# -*- coding: utf-8 -*-
from odoo import http

# class SisTest(http.Controller):
#     @http.route('/sis_test/sis_test/', auth='public')
#     def index(self, **kw):
#         return "Hello, world"

#     @http.route('/sis_test/sis_test/objects/', auth='public')
#     def list(self, **kw):
#         return http.request.render('sis_test.listing', {
#             'root': '/sis_test/sis_test',
#             'objects': http.request.env['sis_test.sis_test'].search([]),
#         })

#     @http.route('/sis_test/sis_test/objects/<model("sis_test.sis_test"):obj>/', auth='public')
#     def object(self, obj, **kw):
#         return http.request.render('sis_test.object', {
#             'object': obj
#         })