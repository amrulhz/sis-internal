# -*- coding: utf-8 -*-
import StringIO
import base64
from odoo import http
from odoo.tools.misc import file_open

# class SisMasterData(http.Controller):
#     @http.route('/sis_master_data/sis_master_data/', auth='public')
#     def index(self, **kw):
#         return "Hello, world"

#     @http.route('/sis_master_data/sis_master_data/objects/', auth='public')
#     def list(self, **kw):
#         return http.request.render('sis_master_data.listing', {
#             'root': '/sis_master_data/sis_master_data',
#             'objects': http.request.env['sis_master_data.sis_master_data'].search([]),
#         })

#     @http.route('/sis_master_data/sis_master_data/objects/<model("sis_master_data.sis_master_data"):obj>/', auth='public')
#     def object(self, obj, **kw):
#         return http.request.render('sis_master_data.object', {
#             'object': obj
#         })

class WebFavicon(http.Controller):

    @http.route('/web_favicon/favicon', type='http', auth="none")
    def icon(self):
        request = http.request
        if 'uid' in request.env.context:
            user = request.env['res.users'].browse(request.env.context['uid'])
            company = user.sudo(user.id).company_id
        else:
            company = request.env['res.company'].search([], limit=1)
        favicon = company.favicon_backend
        favicon_mimetype = company.favicon_backend_mimetype
        if not favicon:
            favicon = file_open('web/static/src/img/favicon.ico')
            favicon_mimetype = 'image/x-icon'
        else:
            favicon = StringIO.StringIO(base64.b64decode(favicon))
        return request.make_response(
            favicon.read(), [('Content-Type', favicon_mimetype)])