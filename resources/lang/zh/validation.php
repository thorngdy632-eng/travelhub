<?php
return json_decode(<<<'JSON'
{"required": ":attribute为必填项。", "email": ":attribute必须是有效的邮箱。", "confirmed": ":attribute两次输入不一致。", "unique": ":attribute已存在。", "exists": "所选:attribute无效。", "integer": ":attribute必须是整数。", "date_format": ":attribute格式不正确。", "before_or_equal": ":attribute不能晚于:date。", "current_password": "密码错误。", "min": {"numeric": ":attribute: 不能少于:min", "string": ":attribute: 不能少于:min"}, "max": {"numeric": ":attribute: 不能超过:max", "string": ":attribute: 不能超过:max"}, "attributes": {"name": "姓名", "email": "邮箱", "password": "密码", "province_id": "省份", "fuel_type": "燃油类型", "price": "价格", "price_date": "日期"}}
JSON, true);
