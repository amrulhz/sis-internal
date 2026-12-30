# -*- coding: utf-8 -*-
from odoo import http

# class PtsIntegrationWaTest(http.Controller):
#     @http.route('/pts_integration_wa_test/pts_integration_wa_test/', auth='public')
#     def index(self, **kw):
#         return "Hello, world"

#     @http.route('/pts_integration_wa_test/pts_integration_wa_test/objects/', auth='public')
#     def list(self, **kw):
#         return http.request.render('pts_integration_wa_test.listing', {
#             'root': '/pts_integration_wa_test/pts_integration_wa_test',
#             'objects': http.request.env['pts_integration_wa_test.pts_integration_wa_test'].search([]),
#         })

#     @http.route('/pts_integration_wa_test/pts_integration_wa_test/objects/<model("pts_integration_wa_test.pts_integration_wa_test"):obj>/', auth='public')
#     def object(self, obj, **kw):
#         return http.request.render('pts_integration_wa_test.object', {
#             'object': obj
#         })