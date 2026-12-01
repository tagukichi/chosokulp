import io, sys
from html.parser import HTMLParser
VOID = {'area','base','br','col','embed','hr','img','input','link','meta','param','source','track','wbr'}
class C(HTMLParser):
    def __init__(self):
        super().__init__(convert_charrefs=True); self.st=[]; self.err=[]
    def handle_starttag(self, t, a):
        if t not in VOID: self.st.append((t, self.getpos()))
    def handle_startendtag(self, t, a): pass
    def handle_endtag(self, t):
        if t in VOID: return
        if self.st and self.st[-1][0]==t: self.st.pop()
        else: self.err.append('mismatch </%s> at %s' % (t, self.getpos()))
for p in sys.argv[1:]:
    c=C(); c.feed(io.open(p,encoding='utf-8').read())
    bad=c.err+['unclosed <%s> %s'%x for x in c.st]
    print(('OK  ' if not bad else 'NG  ')+p); [print('   ',b) for b in bad]
