import cv2, numpy as np, math, json, sys
SPEC=[(s,11.5+(10-s)*16) for s in range(10,0,-1)]
FACIT={'serie':[6.7,8.2,8.8,8.3,7.0,4.9,6.6,8.7,3.6,5.5],'prov':[5.4,2.4,6.4,4.5,9.1,6.5,8.5,9.4,6.5,6.4]}
def analyse(name):
    a=cv2.imread(name+'.jpg'); hsv=cv2.cvtColor(a,cv2.COLOR_BGR2HSV)
    # 1) spegeln (Ø59,5 mm): brunt/svart område, luckor från vita linjer och siffror fylls
    brown=cv2.inRange(hsv,(10,90,90),(28,255,215))
    brown=cv2.morphologyEx(brown,cv2.MORPH_OPEN,cv2.getStructuringElement(cv2.MORPH_ELLIPSE,(11,11)))   # bort med tunna linjer
    brown=cv2.morphologyEx(brown,cv2.MORPH_CLOSE,cv2.getStructuringElement(cv2.MORPH_ELLIPSE,(41,41)))
    n,lab,st,_=cv2.connectedComponentsWithStats(brown,8)
    H,W=brown.shape; cand=[]
    for j in range(1,n):
        x,y,w,h,ar=st[j]
        if w<0.08*W or w>0.6*W or abs(w-h)>0.25*max(w,h): continue
        fill=ar/(w*h)
        if 0.5<fill<0.9: cand.append((ar,j))
    i=max(cand)[1]; ys,xs=np.where(lab==i)
    pts=cv2.convexHull(np.column_stack([xs,ys]).astype(np.int32))
    (cx,cy),(A,B),ang=cv2.fitEllipse(pts)
    # 1b) förfina: tunna mörka ringlinjer på vitt ligger på Ø75,5 … 155,5 mm (8 mm per ring i radie).
    #     Längs många vinklar (inte nära axlarna där siffrorna står) letas linjerna upp;
    #     en ellips per ringlinje ger centrum och skala oberoende av markörer på spegeln.
    g=cv2.cvtColor(a,cv2.COLOR_BGR2GRAY)
    r0=(A+B)/4
    lines={k:[] for k in range(4)}   # ring 6,5,4,3 (radie 37.75, 45.75, 53.75, 61.75 mm)
    for deg in np.arange(0,360,1.0):
        if min(abs(((deg-q+180)%360)-180) for q in (0,90,180,270))<12: continue
        th=math.radians(deg); rs=np.arange(r0*1.05,r0*2.3,0.5)
        xs=(cx+rs*math.cos(th)).astype(int); ys=(cy+rs*math.sin(th)).astype(int)
        ok=(xs>=0)&(ys>=0)&(xs<g.shape[1])&(ys<g.shape[0]); rs,xs,ys=rs[ok],xs[ok],ys[ok]
        prof=g[ys,xs].astype(float)
        base=np.median(prof)
        dips=[]
        k=0
        while k<len(prof):
            if prof[k]<base-45:
                j=k
                while j<len(prof) and prof[j]<base-45: j+=1
                if j-k<15: dips.append((rs[k]+rs[j-1])/2)
                k=j
            else: k+=1
        # första fyra linjerna utanför spegeln, ungefär jämnt fördelade
        dips=[d for d in dips if d>r0*1.12]
        if len(dips)>=4:
            steps=np.diff(dips[:4])
            if steps.max()<1.35*steps.min():
                for q in range(4): lines[q].append((cx+dips[q]*math.cos(th), cy+dips[q]*math.sin(th)))
    fits=[]
    for q,mm in zip(range(4),(37.75,45.75,53.75,61.75)):
        if len(lines[q])>60:
            (ex,ey),(ea,eb),eang=cv2.fitEllipse(np.array(lines[q],np.float32))
            fits.append((mm,ex,ey,ea/2,eb/2,eang))
    if len(fits)>=2:
        cx=np.mean([f[1] for f in fits]); cy=np.mean([f[2] for f in fits]); ang=fits[0][5]
        A=2*29.75*np.mean([f[3]/f[0] for f in fits]); B=2*29.75*np.mean([f[4]/f[0] for f in fits])
    t=math.radians(ang)
    def to_mm(x,y):
        dx,dy=x-cx,y-cy; u=dx*math.cos(t)+dy*math.sin(t); v=-dx*math.sin(t)+dy*math.cos(t)
        un,vn=u/(A/2),v/(B/2); xn=un*math.cos(t)-vn*math.sin(t); yn=un*math.sin(t)+vn*math.cos(t)
        return xn*29.75,-yn*29.75
    pxmm=(A+B)/4/29.75
    # 2) markörer: gröna/gula och röda ringar; Hough-cirklar delar överlappande markörer
    green=cv2.inRange(hsv,(28,70,90),(90,255,255)); red=cv2.inRange(hsv,(0,110,90),(9,255,255))|cv2.inRange(hsv,(168,110,90),(180,255,255))
    m=cv2.GaussianBlur(green|red,(7,7),0)
    rr=int(round(2.25*pxmm*1.0))   # markören ~ kulans storlek (4,5 mm)
    circles=cv2.HoughCircles(m,cv2.HOUGH_GRADIENT,dp=1,minDist=rr*0.55,param1=100,param2=18,minRadius=int(rr*0.6),maxRadius=int(rr*1.6))
    shots=[]
    vis=a.copy(); cv2.ellipse(vis,((cx,cy),(A,B),ang),(255,0,255),3)
    for x,y,r in (circles[0] if circles is not None else []):
        xm,ym=to_mm(x,y); d=math.hypot(xm,ym)
        if d>80: continue
        sc=next((v for v,dia in SPEC if d-2.25<=dia/2),0)
        dec=max(0.0,min(10.9,math.floor((11-d/8)*10+1e-9)/10))   # 10,0 när d=8 mm (5,75+2,25)
        col='röd' if red[int(y),int(x)] or red[max(0,int(y-r)):int(y+r),max(0,int(x-r)):int(x+r)].mean()>40 else 'grön'
        shots.append(dict(x=round(xm,1),y=round(ym,1),score=sc,dec=dec,col=col))
        cv2.circle(vis,(int(x),int(y)),int(r)+5,(255,0,0),3)
    cv2.imwrite(name+'_res.jpg',vis)
    return pxmm,shots
for name in ('serie','prov'):
    pxmm,sh=analyse(name)
    got=sorted(s['dec'] for s in sh); want=sorted(FACIT[name])
    print(f"{name}: px/mm {pxmm:.2f}, {len(sh)} markörer")
    print('  appen  :',got, 'summa', sum(int(x) for x in got))
    print('  Megalink:',want,'summa',sum(int(x) for x in want))
