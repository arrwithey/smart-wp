# Smart AI Assistant v2.0.0

## ما الجديد في v2؟
- **الإجابات المباشرة** — أضف أسئلة + إجابات من لوحة التحكم. عند تطابق سؤال المستخدم يتم الرد فوراً بدون استهلاك OpenAI API.
- **واجهة عربية كاملة** — تدعم RTL وتتكيف تلقائياً مع لغة WordPress.
- **دمج أفضل ما في الإضافتين** — بنية نظيفة من الإضافة المرفوعة + واجهة شاملة.

## التثبيت
1. رفع الملف المضغوط عبر Plugins → Add New → Upload
2. تفعيل الإضافة
3. الذهاب إلى **AI Assistant → إعدادات OpenAI** وإدخال مفتاح API
4. الذهاب إلى **فهرس RAG** والضغط على فهرسة الآن
5. الذهاب إلى **الإجابات المباشرة** وإضافة أسئلة شائعة بإجابات مباشرة

## هيكل الملفات
```
smart-ai-assistant/
├── includes/          ← Autoloader, Plugin, Activator, I18n
├── classes/           ← Database, Settings, OpenAI, RAG, DirectAnswers, ...
├── admin/             ← Admin Controller
├── public/            ← Public Controller, AJAX
├── assets/css/        ← Admin + Public CSS
├── assets/js/         ← Admin + Public JS
├── templates/admin/   ← Admin page templates (Arabic)
├── templates/chat-widget.php
└── languages/         ← Arabic .po file
```
