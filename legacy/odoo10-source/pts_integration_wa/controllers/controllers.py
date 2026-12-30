# -*- coding: utf-8 -*-
from odoo import http

# class PtsIntegrationWa(http.Controller):
#     @http.route('/pts_integration_wa/pts_integration_wa/', auth='public')
#     def index(self, **kw):
#         return "Hello, world"

#     @http.route('/pts_integration_wa/pts_integration_wa/objects/', auth='public')
#     def list(self, **kw):
#         return http.request.render('pts_integration_wa.listing', {
#             'root': '/pts_integration_wa/pts_integration_wa',
#             'objects': http.request.env['pts_integration_wa.pts_integration_wa'].search([]),
#         })

#     @http.route('/pts_integration_wa/pts_integration_wa/objects/<model("pts_integration_wa.pts_integration_wa"):obj>/', auth='public')
#     def object(self, obj, **kw):
#         return http.request.render('pts_integration_wa.object', {
#             'object': obj
#         })